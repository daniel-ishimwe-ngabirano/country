<?php
require_once 'includes/auth.php';

$auth = new Auth();
$error = '';

// Check for redirect parameter
$redirect = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if ($auth->login($email, $password)) {
        if ($redirect) {
            header("Location: $redirect");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    } else {
        $error = "Invalid email or password";
    }
}

// Generate particles for background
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
    <title>INd-Cooperative | Login</title>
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
                <p class="tagline">Financial Freedom Through Cooperation</p>
            </div>
            
            <!-- Header -->
            <div class="header">
                <h1>Welcome Back</h1>
                <p class="subtitle">Sign in to continue your cooperative journey</p>
            </div>
            
            <!-- Alerts -->
            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Success!</strong> Registration complete. You can now login with your credentials.
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Error!</strong> <?php echo $error; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
    <label for="email">
        <i class="fas fa-envelope"></i> Email Address
    </label>
    <input type="email" name="email" id="email" class="form-control" 
           placeholder="Enter your email address" 
           required 
           autofocus
           value="<?php echo isset($_GET['email']) ? htmlspecialchars(urldecode($_GET['email'])) : ''; ?>">
</div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" name="password" id="password" class="form-control" 
                           placeholder="Enter your password" required>
                </div>
                
                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="remember" style="width: auto;">
                        <span style="color: rgba(255, 255, 255, 0.8); font-size: 0.9rem;">Remember me</span>
                    </label>
                    <a href="#" style="color: #a5b4fc; font-size: 0.9rem; font-weight: 500;">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <!-- Divider -->
            <div class="divider">
                <span>New to INd-Cooperative?</span>
            </div>
            
            <!-- Register Link -->
            <div style="text-align: center;">
                <a href="register.php<?php echo $redirect ? '?redirect=' . urlencode($redirect) : ''; ?>" class="btn" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-user-plus"></i> Create New Account
                </a>
            </div>
            
            <!-- Features -->
            <div class="features-grid">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="feature-text">Bank-Level Security</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="feature-text">Instant Processing</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="feature-text">24/7 Support</div>
                </div>
            </div>
            
            <!-- Footer Links -->
            <div class="link-text">
                By continuing, you agree to our 
                <a href="#">Terms of Service</a> and 
                <a href="#">Privacy Policy</a>
            </div>
        </div>
        
        <!-- Scroll Down Indicator -->
        <div class="scroll-indicator" onclick="scrollToFeatures()">
            <div class="scroll-text">Scroll Down</div>
            <div class="mouse">
                <div class="wheel"></div>
            </div>
        </div>
    </div>
    
    <script>
        // Form submission animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const button = this.querySelector('button[type="submit"]');
            const originalText = button.innerHTML;
            
            if (this.checkValidity()) {
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
                button.disabled = true;
            }
        });
        
        // Scroll to features
        function scrollToFeatures() {
            const features = document.querySelector('.features-grid');
            features.scrollIntoView({ behavior: 'smooth' });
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
        
        // Add focus effects
        const inputs = document.querySelectorAll('.form-control');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>