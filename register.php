<?php
require_once 'includes/auth.php';

$auth = new Auth();
$error = '';
$success = '';

// Check if coming from invitation
$invitation_redirect = $_GET['redirect'] ?? '';
if ($invitation_redirect) {
    $_SESSION['invitation_redirect'] = $invitation_redirect;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $deposit_amount = $_POST['deposit_amount'] ?? 0;
    $frequency = $_POST['frequency'] ?? 'weekly';
    $duration = $_POST['duration'] ?? 12;
    
    // Debug: Check what data is being submitted
    error_log("Registration attempt: $email, $first_name $last_name, Role: $role");
    
    // Validate required fields
    if (empty($email) || empty($password) || empty($first_name) || empty($last_name) || empty($role)) {
        $error = "All required fields must be filled.";
    } else {
        // Try to register the user
        if ($user_id = $auth->register($email, $password, $first_name, $last_name, $phone, $role)) {
            error_log("Registration successful for user ID: $user_id");
            
            // SET SUCCESS MESSAGE AND REDIRECT TO LOGIN
            $success = "Registration successful! You can now login with your credentials.";
            
            // Store success in session for login page
            $_SESSION['registration_success'] = true;
            $_SESSION['registered_email'] = $email;
            
            // Redirect to login page with success
            header("Location: login.php?registered=1&email=" . urlencode($email));
            exit();
            
        } else {
            $error = "Registration failed. Email might already exist or there was a database error.";
            error_log("Registration failed for email: $email");
        }
    }
}

// Generate particles
$particles = '';
for ($i = 0; $i < 15; $i++) {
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
    <title>INd-Cooperative | Register</title>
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
                <p class="tagline">Start Your Financial Journey Today</p>
            </div>
            
            <!-- Progress Steps -->
            <div class="progress-steps">
                <div class="step active">
                    <div class="step-number">1</div>
                    <div class="step-label">Account</div>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-label">Profile</div>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-label">Plan</div>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-label">Complete</div>
                </div>
            </div>
            
            <!-- Header -->
            <div class="header">
                <h1>Create Account</h1>
                <p class="subtitle">Join thousands growing their wealth together</p>
            </div>
            
            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Registration Failed!</strong> <?php echo $error; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($success && !$error): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Success!</strong> <?php echo $success; ?>
                    </div>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="login.php" class="btn btn-success">
                        <i class="fas fa-sign-in-alt"></i> Go to Login
                    </a>
                </div>
            <?php else: ?>
            
            <!-- Registration Form -->
            <form method="POST" action="" id="registerForm">
                <!-- Personal Information -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-user" style="color: #a5b4fc;"></i> Personal Information
                    </h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label for="first_name">
                                <i class="fas fa-user-circle"></i> First Name *
                            </label>
                            <input type="text" name="first_name" id="first_name" class="form-control" placeholder="John" required value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="last_name">
                                <i class="fas fa-user-circle"></i> Last Name *
                            </label>
                            <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Doe" required value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Contact Information -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-address-card" style="color: #a5b4fc;"></i> Contact Information
                    </h3>
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email Address *
                        </label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="you@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">
                            <i class="fas fa-phone"></i> Phone Number
                        </label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="+1 (555) 123-4567" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <!-- Security -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-shield-alt" style="color: #a5b4fc;"></i> Security
                    </h3>
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Password *
                        </label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Create a strong password" required>
                        <div style="margin-top: 10px; display: flex; align-items: center; gap: 15px;">
                            <div style="width: 100%; height: 4px; background: rgba(255, 255, 255, 0.1); border-radius: 2px; overflow: hidden;">
                                <div id="passwordStrength" style="width: 0%; height: 100%; background: #f5576c; transition: width 0.3s;"></div>
                            </div>
                            <span id="strengthText" style="font-size: 0.85rem; color: rgba(255, 255, 255, 0.6); min-width: 70px;">Weak</span>
                        </div>
                    </div>
                </div>
                
                <!-- Role Selection -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-users" style="color: #a5b4fc;"></i> Select Your Role *
                    </h3>
                    <div class="role-selection">
                        <div class="role-option">
                            <input type="radio" name="role" value="chief" id="role-chief" required <?php echo (isset($_POST['role']) && $_POST['role'] == 'chief') ? 'checked' : ''; ?>>
                            <label for="role-chief" class="role-label">
                                <div class="role-icon">
                                    <i class="fas fa-crown"></i>
                                </div>
                                <div class="role-name">Chief</div>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" name="role" value="member" id="role-member" required <?php echo (isset($_POST['role']) && $_POST['role'] == 'member') ? 'checked' : ''; ?>>
                            <label for="role-member" class="role-label">
                                <div class="role-icon">
                                    <i class="fas fa-user-friends"></i>
                                </div>
                                <div class="role-name">Member</div>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" name="role" value="receiver" id="role-receiver" required <?php echo (isset($_POST['role']) && $_POST['role'] == 'receiver') ? 'checked' : ''; ?>>
                            <label for="role-receiver" class="role-label">
                                <div class="role-icon">
                                    <i class="fas fa-money-check-alt"></i>
                                </div>
                                <div class="role-name">Receiver</div>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Cooperative Plan -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-chart-line" style="color: #a5b4fc;"></i> Cooperative Plan
                    </h3>
                    <div class="form-group">
                        <label for="deposit_amount">
                            <i class="fas fa-dollar-sign"></i> Deposit Amount
                        </label>
                        <input type="number" name="deposit_amount" id="deposit_amount" class="form-control" placeholder="100.00" step="0.01" value="<?php echo htmlspecialchars($_POST['deposit_amount'] ?? '100.00'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="frequency">
                            <i class="fas fa-calendar-alt"></i> Deposit Frequency
                        </label>
                        <select name="frequency" id="frequency" class="form-control">
                            <option value="">Select Frequency</option>
                            <option value="daily" <?php echo (isset($_POST['frequency']) && $_POST['frequency'] == 'daily') ? 'selected' : ''; ?>>Daily</option>
                            <option value="weekly" <?php echo (isset($_POST['frequency']) && $_POST['frequency'] == 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                            <option value="monthly" <?php echo (isset($_POST['frequency']) && $_POST['frequency'] == 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duration">
                            <i class="fas fa-clock"></i> Duration (weeks)
                        </label>
                        <input type="number" name="duration" id="duration" class="form-control" placeholder="12" value="<?php echo htmlspecialchars($_POST['duration'] ?? '12'); ?>">
                    </div>
                </div>
                
                <!-- Terms & Conditions -->
                <div class="form-group" style="margin: 30px 0;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-weight: normal; text-transform: none;">
                        <input type="checkbox" name="terms" required style="width: auto; margin-top: 3px;">
                        <span style="color: rgba(255, 255, 255, 0.8); line-height: 1.6; font-size: 0.9rem;">
                            I agree to the <a href="#" style="color: #a5b4fc;">Terms of Service</a> and <a href="#" style="color: #a5b4fc;">Privacy Policy</a>.
                            I understand this is a cooperative financial management platform.
                        </span>
                    </label>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-rocket"></i> Create Account
                </button>
            </form>
            <?php endif; ?>
            
            <!-- Login Link -->
            <div class="link-text" style="margin-top: 30px;">
                Already have an account? <a href="login.php<?php echo $invitation_redirect ? '?redirect=' . urlencode($invitation_redirect) : ''; ?>">Sign in here</a>
            </div>
            
            <!-- Features -->
            <div class="features-grid" style="margin-top: 40px;">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="feature-text">Smart Savings</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div class="feature-text">Financial Insights</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="feature-text">Verified Members</div>
                </div>
            </div>
        </div>
        
        <!-- Scroll Down Indicator -->
        <div class="scroll-indicator" onclick="scrollToNextSection()">
            <div class="scroll-text">Scroll Down</div>
            <div class="mouse">
                <div class="wheel"></div>
            </div>
        </div>
    </div>
    
    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            
            // Length check
            if (password.length >= 8) strength += 25;
            if (password.length >= 12) strength += 25;
            
            // Complexity checks
            if (/[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password)) strength += 15;
            if (/[^A-Za-z0-9]/.test(password)) strength += 10;
            
            // Update UI
            strengthBar.style.width = strength + '%';
            
            // Color coding
            if (strength < 50) {
                strengthBar.style.background = '#f5576c';
                strengthText.textContent = 'Weak';
                strengthText.style.color = '#f5576c';
            } else if (strength < 75) {
                strengthBar.style.background = '#fa709a';
                strengthText.textContent = 'Good';
                strengthText.style.color = '#fa709a';
            } else {
                strengthBar.style.background = '#43e97b';
                strengthText.textContent = 'Strong';
                strengthText.style.color = '#43e97b';
            }
        });
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password');
            const terms = document.querySelector('input[name="terms"]');
            const button = this.querySelector('button[type="submit"]');
            const originalText = button.innerHTML;
            
            // Show which fields are required
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = '#f5576c';
                    valid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Please fill in all required fields (marked with *).');
                return false;
            }
            
            if (password.value.length < 8) {
                e.preventDefault();
                password.focus();
                password.style.borderColor = '#f5576c';
                alert('Password must be at least 8 characters long.');
                return false;
            }
            
            if (!terms.checked) {
                e.preventDefault();
                terms.focus();
                alert('Please accept the Terms of Service and Privacy Policy.');
                return false;
            }
            
            // Success animation
            if (this.checkValidity()) {
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
                button.disabled = true;
                
                // Simulate processing
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                }, 2000);
            }
        });
        
        // Role selection enhancement
        document.querySelectorAll('.role-option input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.role-label').forEach(label => {
                    label.style.transform = 'translateY(0)';
                    label.style.boxShadow = 'none';
                });
                
                const selectedLabel = this.nextElementSibling;
                selectedLabel.style.transform = 'translateY(-5px)';
                selectedLabel.style.boxShadow = '0 15px 30px rgba(0, 0, 0, 0.2)';
            });
        });
        
        // Scroll to next section
        function scrollToNextSection() {
            const form = document.getElementById('registerForm');
            const formHeight = form.offsetHeight;
            const scrollPosition = window.pageYOffset + formHeight * 0.7;
            
            window.scrollTo({
                top: scrollPosition,
                behavior: 'smooth'
            });
        }
        
        // Hide scroll indicator when scrolling
        window.addEventListener('scroll', function() {
            const indicator = document.querySelector('.scroll-indicator');
            if (window.pageYOffset > 100) {
                indicator.style.opacity = '0';
                indicator.style.pointerEvents = 'none';
            } else {
                indicator.style.opacity = '0.7';
                indicator.style.pointerEvents = 'auto';
            }
        });
        
        // Input focus effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
        
        // Set default values for role if not set
        document.addEventListener('DOMContentLoaded', function() {
            const roleRadios = document.querySelectorAll('input[name="role"]');
            const hasSelectedRole = Array.from(roleRadios).some(radio => radio.checked);
            
            if (!hasSelectedRole) {
                // Set default to 'member'
                document.getElementById('role-member').checked = true;
                document.getElementById('role-member').dispatchEvent(new Event('change'));
            }
            
            // Auto-focus first field
            document.getElementById('first_name').focus();
        });
    </script>
</body>
</html>