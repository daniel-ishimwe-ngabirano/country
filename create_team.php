<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'chief') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $team_name = $_POST['team_name'];
    $deposit_amount = $_POST['deposit_amount'];
    $frequency = $_POST['frequency'];
    $duration_weeks = $_POST['duration_weeks'];
    $receiver_email = $_POST['receiver_email'] ?? null;
    
    $receiver_id = null;
    if ($receiver_email) {
        $receiver = $auth->getUserByEmail($receiver_email);
        if ($receiver && $receiver['role'] == 'receiver') {
            $receiver_id = $receiver['id'];
        } else {
            $error = "Receiver email not found or user is not a receiver";
        }
    }
    
    if (!$error) {
        $team_id = $functions->createTeam($team_name, $_SESSION['user_id'], $deposit_amount, $frequency, $duration_weeks, $receiver_id);
        
        if ($team_id) {
            $success = "Team created successfully!";
            // Redirect to invites page after creation
            header("Location: invites.php?team_id=$team_id&created=1");
            exit();
        } else {
            $error = "Failed to create team.";
        }
    }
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
    <title>Create Team | INd-Cooperative</title>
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
                <p class="tagline">Build Your Cooperative Team</p>
            </div>
            
            <!-- Header -->
            <div class="header">
                <h1>Create New Team</h1>
                <p class="subtitle">Set up your cooperative savings team</p>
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
            
            <!-- Create Team Form -->
            <form method="POST" action="" id="createTeamForm">
                <!-- Team Information -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-users" style="color: #a5b4fc;"></i> Team Information
                    </h3>
                    <div class="form-group">
                        <label for="team_name">
                            <i class="fas fa-tag"></i> Team Name
                        </label>
                        <input type="text" name="team_name" id="team_name" class="form-control" 
                               placeholder="e.g., Family Savings Group" required>
                    </div>
                </div>
                
                <!-- Deposit Settings -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-money-bill-wave" style="color: #a5b4fc;"></i> Deposit Settings
                    </h3>
                    <div class="form-group">
                        <label for="deposit_amount">
                            <i class="fas fa-dollar-sign"></i> Deposit Amount
                        </label>
                        <input type="number" name="deposit_amount" id="deposit_amount" class="form-control" 
                               placeholder="100.00" step="0.01" min="1" required>
                        <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                            Amount each member will deposit per cycle
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="frequency">
                            <i class="fas fa-calendar-alt"></i> Deposit Frequency
                        </label>
                        <select name="frequency" id="frequency" class="form-control" required>
                            <option value="">Select Frequency</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duration_weeks">
                            <i class="fas fa-clock"></i> Duration (weeks)
                        </label>
                        <input type="number" name="duration_weeks" id="duration_weeks" class="form-control" 
                               placeholder="12" min="1" max="52" required>
                        <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                            How long the team will run (1-52 weeks)
                        </small>
                    </div>
                </div>
                
                <!-- Receiver (Optional) -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-money-check-alt" style="color: #a5b4fc;"></i> Money Receiver (Optional)
                    </h3>
                    <div class="form-group">
                        <label for="receiver_email">
                            <i class="fas fa-envelope"></i> Receiver Email
                        </label>
                        <input type="email" name="receiver_email" id="receiver_email" class="form-control" 
                               placeholder="receiver@example.com">
                        <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                            Enter email of the person who will distribute money at the end (must be registered as receiver)
                        </small>
                    </div>
                </div>
                
                <!-- Summary -->
                <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 25px; margin: 30px 0;">
                    <h3 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-chart-pie" style="color: #a5b4fc;"></i> Team Summary
                    </h3>
                    <div id="teamSummary" style="color: rgba(255, 255, 255, 0.8); line-height: 1.8;">
                        <div><i class="fas fa-info-circle"></i> Fill in the form to see summary</div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" class="btn btn-success" style="flex: 1;">
                        <i class="fas fa-check-circle"></i> Create Team
                    </button>
                    <a href="dashboard.php" class="btn" style="padding: 18px 30px;">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
            
            <!-- Tips -->
            <div style="background: rgba(255, 255, 255, 0.05); border-radius: 15px; padding: 20px; margin-top: 40px;">
                <h4 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-lightbulb" style="color: #fa709a;"></i> Tips for Success
                </h4>
                <ul style="color: rgba(255, 255, 255, 0.7); padding-left: 20px; line-height: 1.6;">
                    <li>Choose a deposit amount that all members can afford</li>
                    <li>Weekly deposits work well for most groups</li>
                    <li>Start with a shorter duration (4-8 weeks) for your first team</li>
                    <li>Invite trusted friends and family members</li>
                    <li>Appoint a reliable receiver for fair money distribution</li>
                </ul>
            </div>
        </div>
    </div>
    
    <script>
        // Update team summary in real-time
        const teamNameInput = document.getElementById('team_name');
        const depositAmountInput = document.getElementById('deposit_amount');
        const frequencySelect = document.getElementById('frequency');
        const durationInput = document.getElementById('duration_weeks');
        const summaryDiv = document.getElementById('teamSummary');
        
        function updateSummary() {
            const teamName = teamNameInput.value || '[Team Name]';
            const depositAmount = parseFloat(depositAmountInput.value) || 0;
            const frequency = frequencySelect.value || 'weekly';
            const duration = parseInt(durationInput.value) || 0;
            
            if (depositAmount === 0 || duration === 0) {
                summaryDiv.innerHTML = `
                    <div><i class="fas fa-info-circle"></i> Fill in the form to see summary</div>
                `;
                return;
            }
            
            // Calculate totals
            const depositsPerMember = {
                'daily': duration * 7,
                'weekly': duration,
                'monthly': Math.ceil(duration / 4)
            }[frequency] || duration;
            
            const totalPerMember = depositAmount * depositsPerMember;
            
            // Update summary
            summaryDiv.innerHTML = `
                <div><i class="fas fa-users"></i> <strong>Team:</strong> ${teamName}</div>
                <div><i class="fas fa-dollar-sign"></i> <strong>Deposit:</strong> $${depositAmount.toFixed(2)} ${frequency}</div>
                <div><i class="fas fa-calendar"></i> <strong>Duration:</strong> ${duration} weeks</div>
                <div><i class="fas fa-calculator"></i> <strong>Total per member:</strong> $${totalPerMember.toFixed(2)}</div>
                <div><i class="fas fa-hand-holding-usd"></i> <strong>Deposits per member:</strong> ${depositsPerMember} times</div>
                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.1);">
                    <small style="color: rgba(255,255,255,0.6);">
                        Each member will deposit $${depositAmount.toFixed(2)} ${frequency} for ${duration} weeks
                    </small>
                </div>
            `;
        }
        
        // Add event listeners
        [teamNameInput, depositAmountInput, frequencySelect, durationInput].forEach(input => {
            input.addEventListener('input', updateSummary);
            input.addEventListener('change', updateSummary);
        });
        
        // Form submission animation
        document.getElementById('createTeamForm').addEventListener('submit', function(e) {
            const button = this.querySelector('button[type="submit"]');
            const originalText = button.innerHTML;
            
            if (this.checkValidity()) {
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Team...';
                button.disabled = true;
            }
        });
        
        // Initialize summary
        updateSummary();
        
        // Focus on team name
        document.addEventListener('DOMContentLoaded', function() {
            teamNameInput.focus();
        });
    </script>
</body>
</html>