<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'member') {
    header("Location: login.php");
    exit();
}

$team_id = $_GET['team_id'] ?? null;
if (!$team_id) {
    header("Location: dashboard.php");
    exit();
}

$team = $functions->getTeam($team_id);
if (!$team || $team['status'] != 'active') {
    header("Location: dashboard.php");
    exit();
}

// Check if user is a member of this team
$user_id = $_SESSION['user_id'];
$conn = getConnection();
$stmt = $conn->prepare("SELECT * FROM team_members WHERE team_id = ? AND user_id = ?");
$stmt->bind_param("ii", $team_id, $user_id);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';
$payment_methods = $functions->getPaymentMethods();

// Handle deposit submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $payment_method_id = $_POST['payment_method'];
    
    // Validate minimum amount
    if ($amount < $team['deposit_amount']) {
        $error = "Minimum deposit amount is $" . number_format($team['deposit_amount'], 2);
    } else {
        // Process based on payment method
        $payment_data = [
            'payment_method_id' => $payment_method_id,
            'payment_reference' => $_POST['payment_reference'] ?? null
        ];
        
        switch ($payment_method_id) {
            case 1: // MTN Mobile Money
            case 2: // Airtel Money
            case 3: // Vodacom MPesa
            case 4: // Orange Money
                $phone = $_POST['mobile_phone'] ?? '';
                $network = ($payment_method_id == 1) ? 'MTN' : 
                          (($payment_method_id == 2) ? 'Airtel' :
                          (($payment_method_id == 3) ? 'Vodacom' : 'Orange'));
                
                // Validate phone number
                $validated_phone = $functions->validatePhoneNumber($phone, $network);
                if (!$validated_phone) {
                    $error = "Invalid $network phone number. Format: 077xxxxxxx or 25677xxxxxxx";
                    break;
                }
                
                // Process mobile money payment
                $result = $functions->processMobileMoneyPayment($validated_phone, $amount, $network);
                
                if ($result['success']) {
                    $payment_data['phone_number'] = $validated_phone;
                    $payment_data['payment_reference'] = $result['transaction_id'];
                    
                    // Record deposit
                    $deposit_id = $functions->recordDepositWithPayment($team_id, $user_id, $amount, $payment_data);
                    if ($deposit_id) {
                        $success = "Mobile Money payment of $" . number_format($amount, 2) . " processed successfully! Transaction ID: " . $result['transaction_id'];
                    } else {
                        $error = "Failed to record deposit.";
                    }
                } else {
                    $error = $result['message'];
                }
                
                break;
                
            case 5: // Credit Card
                $card_number = str_replace(' ', '', $_POST['card_number'] ?? '');
                $expiry = $_POST['card_expiry'] ?? '';
                $cvv = $_POST['card_cvv'] ?? '';
                $card_name = $_POST['card_name'] ?? '';
                
                // Validate expiry (MM/YY)
                if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiry)) {
                    $error = "Invalid expiry date. Format: MM/YY";
                    break;
                }
                
                // Check if card is expired
                $expiry_parts = explode('/', $expiry);
                $expiry_month = $expiry_parts[0];
                $expiry_year = '20' . $expiry_parts[1];
                $current_year = date('Y');
                $current_month = date('m');
                
                if ($expiry_year < $current_year || ($expiry_year == $current_year && $expiry_month < $current_month)) {
                    $error = "Card has expired";
                    break;
                }
                
                // Validate CVV
                if (!preg_match('/^[0-9]{3,4}$/', $cvv)) {
                    $error = "Invalid CVV";
                    break;
                }
                
                // Process card payment
                $result = $functions->processCardPayment($card_number, $expiry, $cvv, $amount, $card_name);
                
                if ($result['success']) {
                    $payment_data['card_last_four'] = $result['last_four'];
                    $payment_data['payment_reference'] = $result['transaction_id'];
                    
                    // Record deposit
                    $deposit_id = $functions->recordDepositWithPayment($team_id, $user_id, $amount, $payment_data);
                    if ($deposit_id) {
                        $success = "Card payment of $" . number_format($amount, 2) . " approved! Transaction ID: " . $result['transaction_id'];
                    } else {
                        $error = "Failed to record deposit.";
                    }
                } else {
                    $error = $result['message'];
                }
                break;
                
            case 6: // Bank Transfer
                $bank_name = $_POST['bank_name'] ?? '';
                $account_number = $_POST['account_number'] ?? '';
                $reference = $_POST['bank_reference'] ?? '';
                
                if (empty($bank_name) || empty($account_number) || empty($reference)) {
                    $error = "Please fill all bank transfer details";
                    break;
                }
                
                $payment_data['bank_name'] = $bank_name;
                $payment_data['account_number'] = $account_number;
                $payment_data['payment_reference'] = $reference;
                
                // Record deposit (pending verification)
                $deposit_id = $functions->recordDepositWithPayment($team_id, $user_id, $amount, $payment_data);
                if ($deposit_id) {
                    $success = "Bank transfer recorded! Reference: $reference. Please make the transfer and wait for verification.";
                } else {
                    $error = "Failed to record deposit.";
                }
                break;
                
            case 7: // Cash
                $payment_data['payment_reference'] = 'CASH_' . time() . '_' . $user_id;
                
                // Record deposit (pending chief approval)
                $deposit_id = $functions->recordDepositWithPayment($team_id, $user_id, $amount, $payment_data);
                if ($deposit_id) {
                    $success = "Cash deposit submitted! Your team chief has been notified to verify and approve your payment.";
                } else {
                    $error = "Failed to record deposit.";
                }
                break;
                
            default:
                $error = "Please select a valid payment method";
                break;
        }
    }
}

// Get user's deposit history
$deposit_history = $functions->getTeamDeposits($team_id, $user_id);
$total_deposited = 0;
$deposits_list = [];
while ($deposit = $deposit_history->fetch_assoc()) {
    $total_deposited += $deposit['amount'];
    $deposits_list[] = $deposit;
}

// Calculate next due date
$last_deposit = empty($deposits_list) ? null : end($deposits_list);
if ($last_deposit) {
    $next_due_date = date('Y-m-d', strtotime($last_deposit['due_date']));
} else {
    $next_due_date = date('Y-m-d', strtotime($team['start_date']));
}

// Generate particles
$particles = '';
for ($i = 0; $i < 10; $i++) {
    $size = rand(2, 6);
    $left = rand(0, 100);
    $top = rand(0, 100);
    $duration = rand(10, 30);
    $delay = rand(0, 20);
    $particles .= "<div class='particle' style='width: {$size}px; height: {$size}px; left: {$left}%; top: {$top}%; animation-delay: {$delay}s; animation-duration: {$duration}s;'></div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Deposit | INd-Cooperative</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <?php echo $particles; ?>
    </div>
    
    <!-- Centered Container -->
    <div class="center-container">
        <!-- Glass Card -->
        <div class="auth-card">
            <!-- Logo -->
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-handshake logo-icon"></i>
                    <span>INd-Cooperative</span>
                </div>
                <p class="tagline">Make Your Team Deposit</p>
            </div>
            
            <!-- Header -->
            <div class="header">
                <h1>Make Deposit</h1>
                <p class="subtitle">Choose your payment method and make a secure deposit</p>
            </div>
            
            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Success!</strong> <?php echo $success; ?>
                    </div>
                </div>
                <?php if (strpos($success, 'Cash deposit') !== false): ?>
                    <div style="background: rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 15px; margin: 15px 0;">
                        <p style="color: rgba(255, 255, 255, 0.8); margin: 0;">
                            <i class="fas fa-info-circle"></i> Your deposit will show as "Pending" until the team chief verifies and approves your cash payment.
                        </p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Payment Error!</strong> <?php echo $error; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Team Info -->
            <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 25px; margin: 20px 0;">
                <h3 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-users" style="color: #a5b4fc;"></i> <?php echo htmlspecialchars($team['name']); ?>
                </h3>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <div>
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">Required Deposit</div>
                        <div style="color: white; font-size: 1.3rem; font-weight: 700;">
                            $<?php echo number_format($team['deposit_amount'], 2); ?> <?php echo $team['frequency']; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">Your Total</div>
                        <div style="color: white; font-size: 1.3rem; font-weight: 700;">
                            $<?php echo number_format($total_deposited, 2); ?>
                        </div>
                    </div>
                </div>
                
                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                    <i class="fas fa-calendar"></i> Next due: <?php echo date('M d, Y', strtotime($next_due_date)); ?>
                </div>
            </div>
            
            <!-- Deposit Form -->
            <form method="POST" action="" id="depositForm">
                <div class="form-group">
                    <label for="amount">
                        <i class="fas fa-dollar-sign"></i> Deposit Amount *
                    </label>
                    <input type="number" name="amount" id="amount" class="form-control" 
                           value="<?php echo $team['deposit_amount']; ?>" step="0.01" min="<?php echo $team['deposit_amount']; ?>" required>
                    <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                        Minimum amount: $<?php echo number_format($team['deposit_amount'], 2); ?>
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="payment_method">
                        <i class="fas fa-credit-card"></i> Payment Method *
                    </label>
                    <select name="payment_method" id="payment_method" class="form-control" required onchange="showPaymentDetails()">
                        <option value="">Select Payment Method</option>
                        <?php while ($method = $payment_methods->fetch_assoc()): ?>
                            <option value="<?php echo $method['id']; ?>"><?php echo htmlspecialchars($method['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <!-- Payment Method Details (Dynamically shown) -->
                <div id="payment_details"></div>
                
                <!-- Terms -->
                <div class="form-group" style="margin: 30px 0;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-weight: normal;">
                        <input type="checkbox" name="terms" required style="width: auto; margin-top: 3px;">
                        <span style="color: rgba(255, 255, 255, 0.8); line-height: 1.6; font-size: 0.9rem;">
                            I authorize this payment and confirm that all information provided is accurate.
                            I understand that payments are processed securely and may take up to 24 hours to reflect.
                        </span>
                    </label>
                </div>
                
                <!-- Action Buttons -->
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" class="btn btn-success" style="flex: 1;" id="submitBtn">
                        <i class="fas fa-check-circle"></i> Process Payment
                    </button>
                    <a href="team_details.php?id=<?php echo $team_id; ?>" class="btn" style="padding: 18px 30px;">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
            
            <!-- Payment Method Instructions -->
            <div style="background: rgba(255, 255, 255, 0.05); border-radius: 15px; padding: 20px; margin-top: 40px;">
                <h4 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-info-circle" style="color: #fa709a;"></i> Payment Instructions
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div>
                        <div style="color: #43e97b; font-weight: 600; margin-bottom: 5px;">
                            <i class="fas fa-mobile-alt"></i> Mobile Money
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.85rem;">
                            Enter your phone number. You'll receive a payment request on your phone.
                        </p>
                    </div>
                    <div>
                        <div style="color: #667eea; font-weight: 600; margin-bottom: 5px;">
                            <i class="fas fa-credit-card"></i> Credit Card
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.85rem;">
                            Secure card processing. Your card details are encrypted and never stored.
                        </p>
                    </div>
                    <div>
                        <div style="color: #fa709a; font-weight: 600; margin-bottom: 5px;">
                            <i class="fas fa-university"></i> Bank Transfer
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.85rem;">
                            Transfer to our bank account. Include the reference number provided.
                        </p>
                    </div>
                    <div>
                        <div style="color: #f5576c; font-weight: 600; margin-bottom: 5px;">
                            <i class="fas fa-money-bill-wave"></i> Cash
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.85rem;">
                            Pay cash to your team chief. They must verify and approve your payment.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payment Details Templates -->
    <div id="templates" style="display: none;">
        <!-- Mobile Money Template -->
        <div id="mobile_money_template">
            <div class="form-group">
                <label for="mobile_phone">
                    <i class="fas fa-phone"></i> Phone Number *
                </label>
                <input type="text" name="mobile_phone" class="form-control" 
                       placeholder="e.g., 0777123456 or 256777123456">
                <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                    Enter your mobile money registered phone number
                </small>
            </div>
            <div class="form-group">
                <label for="payment_reference">
                    <i class="fas fa-receipt"></i> Transaction Reference (Optional)
                </label>
                <input type="text" name="payment_reference" class="form-control" 
                       placeholder="Transaction ID from your mobile money">
            </div>
        </div>
        
        <!-- Credit Card Template -->
        <div id="credit_card_template">
            <div class="form-group">
                <label for="card_name">
                    <i class="fas fa-user"></i> Name on Card *
                </label>
                <input type="text" name="card_name" class="form-control" 
                       placeholder="John Doe" maxlength="50">
            </div>
            <div class="form-group">
                <label for="card_number">
                    <i class="fas fa-credit-card"></i> Card Number *
                </label>
                <input type="text" name="card_number" class="form-control" 
                       placeholder="1234 5678 9012 3456" maxlength="19"
                       oninput="formatCardNumber(this)">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label for="card_expiry">
                        <i class="fas fa-calendar"></i> Expiry Date (MM/YY) *
                    </label>
                    <input type="text" name="card_expiry" class="form-control" 
                           placeholder="MM/YY" maxlength="5"
                           oninput="formatExpiry(this)">
                </div>
                <div class="form-group">
                    <label for="card_cvv">
                        <i class="fas fa-lock"></i> CVV *
                    </label>
                    <input type="password" name="card_cvv" class="form-control" 
                           placeholder="123" maxlength="4">
                </div>
            </div>
        </div>
        
        <!-- Bank Transfer Template -->
        <div id="bank_transfer_template">
            <div class="form-group">
                <label for="bank_name">
                    <i class="fas fa-university"></i> Bank Name *
                </label>
                <input type="text" name="bank_name" class="form-control" 
                       placeholder="e.g., Stanbic Bank, Equity Bank">
            </div>
            <div class="form-group">
                <label for="account_number">
                    <i class="fas fa-hashtag"></i> Account Number *
                </label>
                <input type="text" name="account_number" class="form-control" 
                       placeholder="Your bank account number">
            </div>
            <div class="form-group">
                <label for="bank_reference">
                    <i class="fas fa-receipt"></i> Transfer Reference *
                </label>
                <input type="text" name="bank_reference" class="form-control" 
                       placeholder="Reference number from your bank transfer">
                <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                    Include this reference when making the transfer
                </small>
            </div>
        </div>
        
        <!-- Cash Template -->
        <div id="cash_template">
            <div class="form-group">
                <div style="background: rgba(245, 87, 108, 0.1); border-radius: 10px; padding: 20px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                        <i class="fas fa-exclamation-triangle" style="color: #f5576c; font-size: 1.2rem;"></i>
                        <h4 style="color: white; margin: 0;">Cash Payment Instructions</h4>
                    </div>
                    <ol style="color: rgba(255, 255, 255, 0.8); padding-left: 20px; line-height: 1.6; font-size: 0.9rem;">
                        <li>Pay cash directly to your team chief</li>
                        <li>Get a receipt or proof of payment</li>
                        <li>Your chief must verify and approve the payment</li>
                        <li>Deposit will show as "Pending" until approved</li>
                        <li>Contact your chief after making the payment</li>
                    </ol>
                </div>
            </div>
            <div class="form-group">
                <label for="cash_reference">
                    <i class="fas fa-receipt"></i> Payment Reference (Optional)
                </label>
                <input type="text" name="payment_reference" class="form-control" 
                       placeholder="e.g., Receipt number, transaction ID">
            </div>
        </div>
    </div>
    
    <script>
        // Payment method details
        const paymentDetails = {
            1: document.getElementById('mobile_money_template').innerHTML,
            2: document.getElementById('mobile_money_template').innerHTML,
            3: document.getElementById('mobile_money_template').innerHTML,
            4: document.getElementById('mobile_money_template').innerHTML,
            5: document.getElementById('credit_card_template').innerHTML,
            6: document.getElementById('bank_transfer_template').innerHTML,
            7: document.getElementById('cash_template').innerHTML
        };
        
        function showPaymentDetails() {
            const method = document.getElementById('payment_method').value;
            const detailsDiv = document.getElementById('payment_details');
            
            if (paymentDetails[method]) {
                detailsDiv.innerHTML = paymentDetails[method];
                detailsDiv.style.display = 'block';
                
                // Update submit button text based on method
                const submitBtn = document.getElementById('submitBtn');
                if (method == 7) {
                    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Submit Cash Payment';
                } else {
                    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Process Payment';
                }
            } else {
                detailsDiv.innerHTML = '';
                detailsDiv.style.display = 'none';
            }
        }
        
        // Format card number with spaces
        function formatCardNumber(input) {
            let value = input.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formatted = '';
            
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 == 0) formatted += ' ';
                formatted += value[i];
            }
            
            input.value = formatted.substring(0, 19);
        }
        
        // Format expiry date
        function formatExpiry(input) {
            let value = input.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            
            if (value.length >= 2) {
                input.value = value.substring(0, 2) + '/' + value.substring(2, 4);
            } else {
                input.value = value;
            }
        }
        
        // Form validation
        document.getElementById('depositForm').addEventListener('submit', function(e) {
            const amount = parseFloat(document.getElementById('amount').value);
            const minAmount = <?php echo $team['deposit_amount']; ?>;
            const method = document.getElementById('payment_method').value;
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Validate amount
            if (amount < minAmount) {
                e.preventDefault();
                alert(`Minimum deposit amount is $${minAmount.toFixed(2)}`);
                return false;
            }
            
            // Validate payment method specific fields
            if (!method) {
                e.preventDefault();
                alert('Please select a payment method');
                return false;
            }
            
            // Show processing message
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            // Simulate payment processing delay
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        });
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('amount').focus();
        });
    </script>
</body>
</html>