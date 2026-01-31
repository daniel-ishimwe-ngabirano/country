<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

$team_id = $_GET['team'] ?? null;
$token = $_GET['token'] ?? null;
$error = '';
$success = '';

// Verify invitation
if ($team_id && $token) {
    $expected_token = md5($team_id . 'INd-Cooperative' . floor(time() / (7 * 24 * 60 * 60))); // Weekly rotating token
    
    if ($token !== $expected_token) {
        // Try older token (for backward compatibility)
        $old_token = md5($team_id . 'INd-Cooperative');
        if ($token !== $old_token) {
            $error = "Invalid or expired invitation link.";
        }
    }
    
    if (!$error) {
        $team = $functions->getTeam($team_id);
        if (!$team) {
            $error = "Team not found.";
        } elseif ($team['status'] != 'active') {
            $error = "This team is no longer active.";
        }
    }
} else {
    $error = "Invalid invitation link.";
}

// Handle joining if user is logged in
if ($auth->isLoggedIn() && $team_id && !$error) {
    $user_id = $_SESSION['user_id'];
    
    // Check if user is already a member
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM team_members WHERE team_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $team_id, $user_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        $error = "You are already a member of this team.";
    } else {
        // Add user to team
        if ($functions->addTeamMember($team_id, $user_id)) {
            $success = "You have successfully joined the team!";
        } else {
            $error = "Failed to join the team.";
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
    <title>Join Team | INd-Cooperative</title>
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
            </div>
            
            <!-- Header -->
            <div class="header">
                <h1>Team Invitation</h1>
                <p class="subtitle">You've been invited to join a cooperative team</p>
            </div>
            
            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Error!</strong> <?php echo $error; ?>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 30px;">
                    <a href="dashboard.php" class="btn">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
                
            <!-- Success Message -->
            <?php elseif ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Success!</strong> <?php echo $success; ?>
                    </div>
                </div>
                
                <?php if ($team): ?>
                    <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 25px; margin: 20px 0;">
                        <h3 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-info-circle" style="color: #a5b4fc;"></i> Team Details
                        </h3>
                        <div style="color: rgba(255, 255, 255, 0.8); line-height: 1.8;">
                            <div><i class="fas fa-users"></i> <strong>Team:</strong> <?php echo htmlspecialchars($team['name']); ?></div>
                            <div><i class="fas fa-dollar-sign"></i> <strong>Deposit:</strong> $<?php echo number_format($team['deposit_amount'], 2); ?> <?php echo $team['frequency']; ?></div>
                            <div><i class="fas fa-clock"></i> <strong>Duration:</strong> <?php echo $team['duration_weeks']; ?> weeks</div>
                            <div><i class="fas fa-calendar"></i> <strong>End Date:</strong> <?php echo date('M d, Y', strtotime($team['end_date'])); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div style="text-align: center; margin-top: 30px;">
                    <a href="dashboard.php" class="btn btn-success" style="margin-right: 10px;">
                        <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                    </a>
                    <a href="member_deposit.php?team_id=<?php echo $team_id; ?>" class="btn">
                        <i class="fas fa-money-bill-wave"></i> Make First Deposit
                    </a>
                </div>
                
            <!-- Invitation Details -->
            <?php else: ?>
                <?php if ($team): ?>
                    <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 30px; margin: 20px 0;">
                        <div style="text-align: center; margin-bottom: 25px;">
                            <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 15px;">
                                <i class="fas fa-users" style="font-size: 2rem; color: white;"></i>
                            </div>
                            <h2 style="color: white; margin-bottom: 10px;"><?php echo htmlspecialchars($team['name']); ?></h2>
                            <p style="color: rgba(255, 255, 255, 0.7);">You've been invited to join this cooperative team</p>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin: 25px 0;">
                            <div style="text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 800; color: #667eea; margin-bottom: 5px;">
                                    $<?php echo number_format($team['deposit_amount'], 0); ?>
                                </div>
                                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">Deposit Amount</div>
                            </div>
                            
                            <div style="text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 800; color: #43e97b; margin-bottom: 5px;">
                                    <?php echo ucfirst($team['frequency']); ?>
                                </div>
                                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">Frequency</div>
                            </div>
                            
                            <div style="text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 800; color: #fa709a; margin-bottom: 5px;">
                                    <?php echo $team['duration_weeks']; ?>
                                </div>
                                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">Weeks</div>
                            </div>
                        </div>
                        
                        <div style="background: rgba(255, 255, 255, 0.05); border-radius: 10px; padding: 15px; margin-top: 20px;">
                            <div style="display: flex; align-items: center; gap: 10px; color: rgba(255, 255, 255, 0.8);">
                                <i class="fas fa-calendar-check" style="color: #a5b4fc;"></i>
                                <span>Team ends on <?php echo date('F j, Y', strtotime($team['end_date'])); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Join Options -->
                <div style="margin-top: 30px;">
                    <?php if ($auth->isLoggedIn()): ?>
                        <form method="POST" action="">
                            <button type="submit" name="join" class="btn btn-success" style="width: 100%;">
                                <i class="fas fa-user-check"></i> Join Team Now
                            </button>
                        </form>
                        
                        <div style="text-align: center; margin-top: 20px;">
                            <p style="color: rgba(255, 255, 255, 0.7);">
                                Joining as: <strong><?php echo $_SESSION['name']; ?></strong>
                            </p>
                            <a href="logout.php?redirect=join.php?team=<?php echo $team_id; ?>&token=<?php echo $token; ?>" 
                               style="color: #a5b4fc; font-size: 0.9rem;">
                               Not you? Switch account
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center;">
                            <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 25px;">
                                You need to log in to accept this invitation
                            </p>
                            
                            <div style="display: flex; gap: 15px; justify-content: center;">
                                <a href="login.php?redirect=<?php echo urlencode("join.php?team=$team_id&token=$token"); ?>" class="btn">
                                    <i class="fas fa-sign-in-alt"></i> Login
                                </a>
                                <a href="register.php?redirect=<?php echo urlencode("join.php?team=$team_id&token=$token"); ?>" class="btn btn-success">
                                    <i class="fas fa-user-plus"></i> Register
                                </a>
                            </div>
                            
                            <p style="color: rgba(255, 255, 255, 0.6); margin-top: 20px; font-size: 0.9rem;">
                                <i class="fas fa-info-circle"></i> Registration takes less than 2 minutes
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Terms -->
                <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                    <p style="color: rgba(255, 255, 255, 0.6); font-size: 0.9rem; text-align: center;">
                        By joining, you agree to the team's deposit schedule and terms. 
                        You can leave the team at any time from your dashboard.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Auto-submit join form if user is logged in and no errors
        document.addEventListener('DOMContentLoaded', function() {
            const joinForm = document.querySelector('form[action=""]');
            if (joinForm && !document.querySelector('.alert-error')) {
                // Small delay for better UX
                setTimeout(() => {
                    const joinButton = joinForm.querySelector('button[name="join"]');
                    if (joinButton) {
                        joinButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Joining Team...';
                        joinButton.disabled = true;
                        joinForm.submit();
                    }
                }, 1000);
            }
        });
    </script>
</body>
</html>