<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'chief') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle cash approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $deposit_id = $_POST['deposit_id'];
    $action = $_POST['action'];
    $notes = $_POST['notes'] ?? '';
    
    if ($action == 'approve') {
        if ($functions->approveCashDeposit($deposit_id, $user_id, $notes)) {
            $success = "Cash deposit approved successfully!";
        } else {
            $error = "Failed to approve deposit.";
        }
    } elseif ($action == 'reject') {
        if ($functions->rejectCashDeposit($deposit_id, $user_id, $notes)) {
            $success = "Cash deposit rejected.";
        } else {
            $error = "Failed to reject deposit.";
        }
    }
}

// Get pending cash approvals
$pending_cash = $functions->getPendingCashApprovals($user_id);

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
    <title>Cash Approvals | INd-Cooperative</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <?php echo $particles; ?>
    </div>
    
    <!-- Dashboard Container -->
    <div class="dashboard-container">
        <!-- Dashboard Card -->
        <div class="dashboard-card">
            <!-- Header -->
            <div class="dashboard-header">
                <div>
                    <h1 style="color: white; margin-bottom: 10px;">Cash Payment Approvals</h1>
                    <span class="user-role">Team Chief</span>
                </div>
                <div class="user-info">
                    <a href="dashboard.php" class="btn" style="padding: 10px 20px;">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div><?php echo $success; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($pending_cash->num_rows > 0): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Team</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($deposit = $pending_cash->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                                border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                <?php echo strtoupper(substr($deposit['first_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 600; color: white;">
                                                    <?php echo htmlspecialchars($deposit['first_name'] . ' ' . $deposit['last_name']); ?>
                                                </div>
                                                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                                                    <?php echo htmlspecialchars($deposit['email']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($deposit['team_name']); ?></td>
                                    <td>
                                        <div style="font-weight: 700; color: white;">
                                            $<?php echo number_format($deposit['amount'], 2); ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($deposit['deposit_date'])); ?></td>
                                    <td>
                                        <code style="background: rgba(255, 255, 255, 0.1); padding: 2px 8px; border-radius: 4px; font-size: 0.9rem;">
                                            <?php echo htmlspecialchars($deposit['payment_reference']); ?>
                                        </code>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 10px;">
                                            <button onclick="showApproveModal(<?php echo $deposit['id']; ?>, '<?php echo htmlspecialchars($deposit['first_name'] . ' ' . $deposit['last_name']); ?>', <?php echo $deposit['amount']; ?>)" 
                                                    class="btn btn-success" style="padding: 5px 15px; font-size: 0.8rem;">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button onclick="showRejectModal(<?php echo $deposit['id']; ?>, '<?php echo htmlspecialchars($deposit['first_name'] . ' ' . $deposit['last_name']); ?>')" 
                                                    class="btn btn-danger" style="padding: 5px 15px; font-size: 0.8rem;">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px 20px; color: rgba(255, 255, 255, 0.7);">
                    <i class="fas fa-money-bill-wave" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 15px;">No Pending Cash Approvals</h3>
                    <p>All cash payments have been verified and approved.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Approve Modal -->
    <div id="approveModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        background: rgba(0,0,0,0.8); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: #1a1a2e; padding: 40px; border-radius: 20px; max-width: 500px; width: 90%;">
            <h3 style="color: white; margin-bottom: 20px;" id="approveTitle">Approve Cash Payment</h3>
            <form method="POST" action="">
                <input type="hidden" name="deposit_id" id="approveDepositId">
                <input type="hidden" name="action" value="approve">
                
                <div class="form-group">
                    <label for="approveNotes" style="color: rgba(255, 255, 255, 0.9);">
                        <i class="fas fa-comment"></i> Notes (Optional)
                    </label>
                    <textarea name="notes" id="approveNotes" class="form-control" 
                              placeholder="e.g., Received cash, receipt number, etc." 
                              rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 25px;">
                    <button type="button" onclick="hideApproveModal()" class="btn" style="background: rgba(255, 255, 255, 0.1);">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Confirm Approval
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Reject Modal -->
    <div id="rejectModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        background: rgba(0,0,0,0.8); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: #1a1a2e; padding: 40px; border-radius: 20px; max-width: 500px; width: 90%;">
            <h3 style="color: white; margin-bottom: 20px;" id="rejectTitle">Reject Cash Payment</h3>
            <form method="POST" action="">
                <input type="hidden" name="deposit_id" id="rejectDepositId">
                <input type="hidden" name="action" value="reject">
                
                <div class="form-group">
                    <label for="rejectNotes" style="color: rgba(255, 255, 255, 0.9);">
                        <i class="fas fa-comment"></i> Reason for Rejection *
                    </label>
                    <textarea name="notes" id="rejectNotes" class="form-control" 
                              placeholder="Please explain why this payment is being rejected..." 
                              rows="3" required></textarea>
                </div>
                
                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 25px;">
                    <button type="button" onclick="hideRejectModal()" class="btn" style="background: rgba(255, 255, 255, 0.1);">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times"></i> Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal functions
        function showApproveModal(depositId, memberName, amount) {
            document.getElementById('approveTitle').textContent = `Approve $${amount} from ${memberName}`;
            document.getElementById('approveDepositId').value = depositId;
            document.getElementById('approveModal').style.display = 'flex';
        }
        
        function hideApproveModal() {
            document.getElementById('approveModal').style.display = 'none';
        }
        
        function showRejectModal(depositId, memberName) {
            document.getElementById('rejectTitle').textContent = `Reject Payment from ${memberName}`;
            document.getElementById('rejectDepositId').value = depositId;
            document.getElementById('rejectModal').style.display = 'flex';
        }
        
        function hideRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        document.getElementById('approveModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideApproveModal();
            }
        });
        
        document.getElementById('rejectModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideRejectModal();
            }
        });
        
        // Auto-refresh every 30 seconds for new approvals
        setTimeout(() => {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>