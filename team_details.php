<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$team_id = $_GET['id'] ?? null;
if (!$team_id) {
    header("Location: dashboard.php");
    exit();
}

$team = $functions->getTeam($team_id);
if (!$team) {
    header("Location: dashboard.php");
    exit();
}

// Check if user has access to this team
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$is_member = false;
$is_chief = ($team['chief_id'] == $user_id);
if (!$is_chief) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM team_members WHERE team_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $team_id, $user_id);
    $stmt->execute();
    $is_member = ($stmt->get_result()->num_rows > 0);
}

if (!$is_chief && !$is_member && $user_role != 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Get team data
$members = $functions->getTeamMembers($team_id);
$deposit_summary = $functions->getDepositSummary($team_id);
$team_stats = $functions->getTeamStatistics($team_id);
$total_deposits = $functions->getTotalDeposits($team_id);

// Handle team deletion
if (isset($_GET['delete']) && $is_chief && $team['status'] == 'completed') {
    if ($functions->deleteTeam($team_id)) {
        header("Location: dashboard.php?deleted=1");
        exit();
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
    <title>Team Details | INd-Cooperative</title>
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
                    <h1 style="color: white; margin-bottom: 10px;"><?php echo htmlspecialchars($team['name']); ?></h1>
                    <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <span class="user-role" style="background: <?php echo $team['status'] == 'active' ? 'var(--success-gradient)' : '#667eea'; ?>;">
                            <?php echo ucfirst($team['status']); ?>
                        </span>
                        <?php if ($is_chief): ?>
                            <span style="background: var(--primary-gradient); padding: 4px 12px; border-radius: 20px; 
                                font-size: 0.8rem; font-weight: 600; color: white;">
                                <i class="fas fa-crown"></i> Team Chief
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="user-info">
                    <a href="dashboard.php" class="btn" style="padding: 10px 20px;">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                    <?php if ($is_chief): ?>
                        <a href="invites.php?team_id=<?php echo $team_id; ?>" class="btn btn-success" style="padding: 10px 20px;">
                            <i class="fas fa-user-plus"></i> Invite Members
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Team Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $team_stats['total_members'] ?? 0; ?></div>
                    <div class="stat-label">Total Members</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($total_deposits, 2); ?></div>
                    <div class="stat-label">Total Deposits</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo $team_stats['total_deposits'] ?? 0; ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-number">
                        <?php 
                        $total_possible = ($team_stats['total_members'] ?? 0) * $team['duration_weeks'] * 
                            ($team['frequency'] == 'daily' ? 7 : ($team['frequency'] == 'weekly' ? 1 : 0.25));
                        $completion = $total_possible > 0 ? ($team_stats['total_deposits'] ?? 0) / $total_possible * 100 : 0;
                        echo round($completion, 1) . '%';
                        ?>
                    </div>
                    <div class="stat-label">Completion</div>
                </div>
            </div>
            
            <!-- Team Information -->
            <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 25px; margin: 30px 0;">
                <h3 style="color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-info-circle" style="color: #a5b4fc;"></i> Team Information
                </h3>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div>
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; margin-bottom: 5px;">Deposit Amount</div>
                        <div style="color: white; font-size: 1.2rem; font-weight: 600;">
                            $<?php echo number_format($team['deposit_amount'], 2); ?> <?php echo $team['frequency']; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; margin-bottom: 5px;">Duration</div>
                        <div style="color: white; font-size: 1.2rem; font-weight: 600;">
                            <?php echo $team['duration_weeks']; ?> weeks
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; margin-bottom: 5px;">Start Date</div>
                        <div style="color: white; font-size: 1.2rem; font-weight: 600;">
                            <?php echo date('M d, Y', strtotime($team['start_date'])); ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; margin-bottom: 5px;">End Date</div>
                        <div style="color: white; font-size: 1.2rem; font-weight: 600;">
                            <?php echo date('M d, Y', strtotime($team['end_date'])); ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($team['receiver_id']): 
                    $receiver = $auth->getUser($team['receiver_id']);
                ?>
                    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                        <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; margin-bottom: 5px;">Money Receiver</div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                <?php echo strtoupper(substr($receiver['first_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="color: white; font-weight: 600;">
                                    <?php echo htmlspecialchars($receiver['first_name'] . ' ' . $receiver['last_name']); ?>
                                </div>
                                <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                                    <?php echo htmlspecialchars($receiver['email']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Member Performance -->
            <h2 style="color: white; margin: 40px 0 20px 0;">Member Performance</h2>
            
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Total Deposited</th>
                            <th>Total Deposits</th>
                            <th>Missed Deposits</th>
                            <th>Last Deposit</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($member = $deposit_summary->fetch_assoc()): 
                            $member_total = $member['total_paid'] ?? 0;
                            $member_deposits = $member['total_deposits'] ?? 0;
                            $missed_count = $member['missed_count'] ?? 0;
                            $last_deposit = $member['last_due_date'] ? date('M d', strtotime($member['last_due_date'])) : 'Never';
                            
                            // Determine status
                            if ($missed_count > 2) {
                                $status = 'Missed';
                                $status_class = 'status-missed';
                            } elseif ($member_deposits > 0) {
                                $status = 'Active';
                                $status_class = 'status-paid';
                            } else {
                                $status = 'Pending';
                                $status_class = 'status-pending';
                            }
                        ?>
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
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-dollar-sign" style="color: #43e97b;"></i>
                                        <span style="font-weight: 600;">$<?php echo number_format($member_total, 2); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $member_deposits; ?></td>
                                <td>
                                    <?php if ($missed_count > 0): ?>
                                        <span style="color: #f5576c; font-weight: 600;">
                                            <i class="fas fa-exclamation-triangle"></i> <?php echo $missed_count; ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #43e97b;">
                                            <i class="fas fa-check-circle"></i> 0
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $last_deposit; ?></td>
                                <td>
                                    <span class="status <?php echo $status_class; ?>"><?php echo $status; ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Progress Bar -->
            <div style="margin-top: 40px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span style="color: white; font-weight: 600;">Team Progress</span>
                    <span style="color: rgba(255, 255, 255, 0.7);">
                        <?php 
                        $days_left = max(0, floor((strtotime($team['end_date']) - time()) / (60 * 60 * 24)));
                        echo $days_left . ' days remaining';
                        ?>
                    </span>
                </div>
                <div style="width: 100%; height: 10px; background: rgba(255, 255, 255, 0.1); border-radius: 5px; overflow: hidden;">
                    <div style="width: <?php echo min(100, $completion); ?>%; height: 100%; background: linear-gradient(90deg, #667eea, #764ba2); border-radius: 5px;"></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 5px;">
                    <span style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                        Started: <?php echo date('M d', strtotime($team['start_date'])); ?>
                    </span>
                    <span style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                        Ends: <?php echo date('M d', strtotime($team['end_date'])); ?>
                    </span>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div style="display: flex; gap: 15px; margin-top: 40px; flex-wrap: wrap;">
                <?php if ($is_chief): ?>
                    <a href="invites.php?team_id=<?php echo $team_id; ?>" class="btn btn-success">
                        <i class="fas fa-user-plus"></i> Invite Members
                    </a>
                    
                    <?php if ($team['status'] == 'active'): ?>
                        <button onclick="showDistributeModal()" class="btn">
                            <i class="fas fa-money-check-alt"></i> Distribute Funds
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($team['status'] == 'completed'): ?>
                        <a href="?id=<?php echo $team_id; ?>&delete=1" class="btn btn-danger" 
                           onclick="return confirm('Are you sure you want to delete this team? This action cannot be undone.')">
                            <i class="fas fa-trash"></i> Delete Team
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($is_member): ?>
                    <a href="member_deposit.php?team_id=<?php echo $team_id; ?>" class="btn btn-success">
                        <i class="fas fa-money-bill-wave"></i> Make Deposit
                    </a>
                <?php endif; ?>
                
                <a href="dashboard.php" class="btn" style="background: rgba(255, 255, 255, 0.1);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
    
    <!-- Distribute Funds Modal -->
    <div id="distributeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        background: rgba(0,0,0,0.8); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: #1a1a2e; padding: 40px; border-radius: 20px; max-width: 500px; width: 90%;">
            <h3 style="color: white; margin-bottom: 20px;">Distribute Team Funds</h3>
            <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 25px;">
                This will mark the team as completed and distribute $<?php echo number_format($total_deposits, 2); ?> 
                to the money receiver. The receiver will then distribute funds to each member based on their contributions.
            </p>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end;">
                <button onclick="hideDistributeModal()" class="btn" style="background: rgba(255, 255, 255, 0.1);">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button onclick="distributeFunds()" class="btn btn-success">
                    <i class="fas fa-check"></i> Confirm Distribution
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Modal functions
        function showDistributeModal() {
            document.getElementById('distributeModal').style.display = 'flex';
        }
        
        function hideDistributeModal() {
            document.getElementById('distributeModal').style.display = 'none';
        }
        
        function distributeFunds() {
            // In a real implementation, this would make an AJAX call
            alert('Fund distribution feature would be implemented here. This would mark the team as completed and notify the receiver.');
            hideDistributeModal();
        }
        
        // Close modal when clicking outside
        document.getElementById('distributeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideDistributeModal();
            }
        });
        
        // Animate progress bar
        document.addEventListener('DOMContentLoaded', function() {
            const progressBar = document.querySelector('div[style*="width: <?php echo min(100, $completion); ?>%"]');
            progressBar.style.width = '0%';
            
            setTimeout(() => {
                progressBar.style.transition = 'width 2s ease-in-out';
                progressBar.style.width = '<?php echo min(100, $completion); ?>%';
            }, 500);
        });
    </script>
</body>
</html>