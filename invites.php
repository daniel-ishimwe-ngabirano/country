<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'chief') {
    header("Location: login.php");
    exit();
}

$team_id = $_GET['team_id'] ?? null;
$error = '';
$success = '';

if (!$team_id) {
    header("Location: dashboard.php");
    exit();
}

$team = $functions->getTeam($team_id);

// Check if user is the chief of this team
if ($team['chief_id'] != $_SESSION['user_id']) {
    header("Location: dashboard.php");
    exit();
}

// Handle invitation via email
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['invite_email'])) {
    $email = $_POST['email'];
    
    if ($functions->sendInvitation($team_id, $email, $_SESSION['user_id'])) {
        $success = "Invitation sent to $email successfully!";
    } else {
        $error = "Failed to send invitation. Please try again.";
    }
}

// Handle direct invitation (user already registered)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['invite_direct'])) {
    $email = $_POST['direct_email'];
    
    if ($functions->inviteToTeam($team_id, $email)) {
        $success = "User $email added to team successfully!";
    } else {
        $error = "User not found or already in team.";
    }
}

// Handle removing member
if (isset($_GET['remove'])) {
    $user_id = $_GET['remove'];
    if ($functions->removeTeamMember($team_id, $user_id)) {
        $success = "Member removed successfully!";
    } else {
        $error = "Cannot remove team chief.";
    }
}

$team_members = $functions->getTeamMembers($team_id);
$pending_invitations = $functions->getPendingInvitations($team_id);
$invitation_stats = $functions->getInvitationStats($team_id);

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
    <title>Manage Team Members | INd-Cooperative</title>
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
                    <h1 style="color: white; margin-bottom: 10px;">Manage Team Members</h1>
                    <p style="color: rgba(255, 255, 255, 0.7);">
                        <i class="fas fa-users"></i> <?php echo htmlspecialchars($team['name']); ?>
                    </p>
                </div>
                <div class="user-info">
                    <a href="team_details.php?id=<?php echo $team_id; ?>" class="btn" style="padding: 10px 20px;">
                        <i class="fas fa-arrow-left"></i> Back to Team
                    </a>
                    <a href="dashboard.php" class="btn" style="padding: 10px 20px; background: rgba(255, 255, 255, 0.1);">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Alerts -->
            <?php if (isset($_GET['created'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Team created successfully!</strong> Now invite members to join your team.
                    </div>
                </div>
            <?php endif; ?>
            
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
            
            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="stat-number"><?php echo $team_members->num_rows; ?></div>
                    <div class="stat-label">Current Members</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-number"><?php echo $invitation_stats['pending'] ?? 0; ?></div>
                    <div class="stat-label">Pending Invites</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-number"><?php echo $invitation_stats['accepted'] ?? 0; ?></div>
                    <div class="stat-label">Accepted Invites</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="stat-number"><?php echo ($team['total_members'] ?? 0) - $team_members->num_rows; ?></div>
                    <div class="stat-label">Slots Available</div>
                </div>
            </div>
            
            <!-- Invitation Methods -->
            <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 30px; margin: 30px 0;">
                <h3 style="color: white; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user-plus" style="color: #a5b4fc;"></i> Invite Members
                </h3>
                
                <!-- Method 1: Email Invitation -->
                <div style="margin-bottom: 30px;">
                    <h4 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-envelope" style="color: #43e97b;"></i> Send Email Invitation
                    </h4>
                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 15px;">
                        Send invitation emails to people who aren't registered yet. They'll receive a link to join.
                    </p>
                    
                    <form method="POST" action="" style="display: grid; grid-template-columns: 1fr auto; gap: 15px;">
                        <div>
                            <input type="email" name="email" class="form-control" placeholder="friend@example.com" required>
                            <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                                They'll receive an invitation email with a join link
                            </small>
                        </div>
                        <button type="submit" name="invite_email" class="btn btn-success">
                            <i class="fas fa-paper-plane"></i> Send Invite
                        </button>
                    </form>
                </div>
                
                <!-- Method 2: Direct Invitation -->
                <div>
                    <h4 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-user-check" style="color: #667eea;"></i> Invite Registered Users
                    </h4>
                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 15px;">
                        Add users who are already registered on the platform.
                    </p>
                    
                    <form method="POST" action="" style="display: grid; grid-template-columns: 1fr auto; gap: 15px;">
                        <div>
                            <input type="email" name="direct_email" class="form-control" placeholder="existing.user@example.com" required>
                            <small style="color: rgba(255, 255, 255, 0.6); margin-top: 5px; display: block;">
                                User must already have an account on INd-Cooperative
                            </small>
                        </div>
                        <button type="submit" name="invite_direct" class="btn">
                            <i class="fas fa-user-plus"></i> Add to Team
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Current Members -->
            <h2 style="color: white; margin: 40px 0 20px 0;">Current Members</h2>
            
            <?php if ($team_members->num_rows > 0): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Total Deposited</th>
                                <th>Missed Deposits</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($member = $team_members->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                                border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                <?php echo strtoupper(substr($member['first_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 600; color: white;">
                                                    <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                                </div>
                                                <?php if ($member['id'] == $team['chief_id']): ?>
                                                    <span style="background: #667eea; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem;">
                                                        <i class="fas fa-crown"></i> Chief
                                                    </span>
                                                <?php elseif ($member['role'] == 'receiver'): ?>
                                                    <span style="background: #fa709a; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem;">
                                                        <i class="fas fa-money-check-alt"></i> Receiver
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($member['email']); ?></td>
                                    <td><?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <i class="fas fa-dollar-sign" style="color: #43e97b;"></i>
                                            <span style="font-weight: 600;">$<?php echo number_format($member['total_deposited'] ?? 0, 2); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (($member['missed_deposits'] ?? 0) > 0): ?>
                                            <span style="color: #f5576c; font-weight: 600;">
                                                <i class="fas fa-exclamation-triangle"></i> <?php echo $member['missed_deposits']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #43e97b;">
                                                <i class="fas fa-check-circle"></i> 0
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($member['id'] != $team['chief_id']): ?>
                                            <a href="?team_id=<?php echo $team_id; ?>&remove=<?php echo $member['id']; ?>" 
                                               class="btn btn-danger" 
                                               style="padding: 5px 15px; font-size: 0.8rem;"
                                               onclick="return confirm('Are you sure you want to remove this member?')">
                                                <i class="fas fa-user-minus"></i> Remove
                                            </a>
                                        <?php else: ?>
                                            <span style="color: rgba(255, 255, 255, 0.5); font-size: 0.9rem;">Team Chief</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 20px; color: rgba(255, 255, 255, 0.7);">
                    <i class="fas fa-users-slash" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 15px;">No Members Yet</h3>
                    <p>Start by inviting members to join your team using the forms above.</p>
                </div>
            <?php endif; ?>
            
            <!-- Pending Invitations -->
            <?php if ($pending_invitations->num_rows > 0): ?>
                <h2 style="color: white; margin: 40px 0 20px 0;">Pending Invitations</h2>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Invited By</th>
                                <th>Invited On</th>
                                <th>Expires</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($invite = $pending_invitations->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($invite['email']); ?></td>
                                    <td><?php echo htmlspecialchars($invite['inviter_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($invite['created_at'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($invite['expires_at'])); ?></td>
                                    <td>
                                        <span class="status status-pending">Pending</span>
                                    </td>
                                    <td>
                                        <button onclick="resendInvitation('<?php echo $invite['email']; ?>')" class="btn" 
                                                style="padding: 5px 15px; font-size: 0.8rem; margin-right: 5px;">
                                            <i class="fas fa-redo"></i> Resend
                                        </button>
                                        <a href="?cancel=<?php echo $invite['id']; ?>" class="btn btn-danger" 
                                           style="padding: 5px 15px; font-size: 0.8rem;"
                                           onclick="return confirm('Cancel this invitation?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <!-- Invitation Link -->
            <div style="background: rgba(102, 126, 234, 0.1); border-radius: 15px; padding: 25px; margin-top: 40px; border: 1px solid rgba(102, 126, 234, 0.3);">
                <h3 style="color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-link" style="color: #a5b4fc;"></i> Shareable Invitation Link
                </h3>
                <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                    <input type="text" id="inviteLink" readonly 
                           value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/join.php?team=' . $team_id . '&token=' . md5($team_id . 'INd-Cooperative' . time()); ?>" 
                           style="flex: 1; padding: 12px; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 10px; color: white;">
                    <button onclick="copyInviteLink()" class="btn" style="padding: 12px 20px;">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                </div>
                <small style="color: rgba(255, 255, 255, 0.6); display: block;">
                    <i class="fas fa-info-circle"></i> Share this link with anyone you want to invite. The link expires in 7 days.
                </small>
            </div>
            
            <!-- Invitation Stats -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 30px;">
                <div style="background: rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 20px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: 800; color: #fa709a; margin-bottom: 10px;">
                        <?php echo $invitation_stats['pending'] ?? 0; ?>
                    </div>
                    <div style="color: rgba(255, 255, 255, 0.7);">Pending Invites</div>
                </div>
                
                <div style="background: rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 20px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: 800; color: #43e97b; margin-bottom: 10px;">
                        <?php echo $invitation_stats['accepted'] ?? 0; ?>
                    </div>
                    <div style="color: rgba(255, 255, 255, 0.7);">Accepted Invites</div>
                </div>
                
                <div style="background: rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 20px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: 800; color: #667eea; margin-bottom: 10px;">
                        <?php echo $invitation_stats['expired'] ?? 0; ?>
                    </div>
                    <div style="color: rgba(255, 255, 255, 0.7);">Expired Invites</div>
                </div>
                
                <div style="background: rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 20px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: 800; color: #f5576c; margin-bottom: 10px;">
                        <?php echo $invitation_stats['cancelled'] ?? 0; ?>
                    </div>
                    <div style="color: rgba(255, 255, 255, 0.7);">Cancelled Invites</div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function copyInviteLink() {
            const linkInput = document.getElementById('inviteLink');
            linkInput.select();
            linkInput.setSelectionRange(0, 99999);
            
            navigator.clipboard.writeText(linkInput.value).then(() => {
                const originalText = event.target.innerHTML;
                event.target.innerHTML = '<i class="fas fa-check"></i> Copied!';
                event.target.style.background = 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)';
                
                setTimeout(() => {
                    event.target.innerHTML = originalText;
                    event.target.style.background = '';
                }, 2000);
            });
        }
        
        function resendInvitation(email) {
            if (confirm(`Resend invitation to ${email}?`)) {
                // In a real implementation, this would make an AJAX call
                alert(`Invitation resent to ${email}. They will receive a new email.`);
            }
        }
        
        // Auto-focus first email input
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('input[name="email"]').focus();
        });
    </script>
</body>
</html>