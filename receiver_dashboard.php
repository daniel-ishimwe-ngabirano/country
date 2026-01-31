

  
<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'receiver') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get teams where user is receiver
$teams = $functions->getTeamsByReceiver($user_id);
$completed_teams = $functions->getCompletedTeams();

// Handle payment distribution
if (isset($_GET['distribute'])) {
    $team_id = $_GET['distribute'];
    $team = $functions->getTeam($team_id);
    
    if ($team && $team['receiver_id'] == $user_id && $team['status'] == 'active') {
        if ($functions->distributePayments($team_id, $user_id)) {
            header("Location: receiver_dashboard.php?distributed=1");
            exit();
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
    <title>Receiver Dashboard | INd-Cooperative</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <?php echo $particles; ?>
    </div>

    <!-- Notifications -->
    <div style="margin: 30px 0;">
        <h3 style="color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-bell" style="color: #fa709a;"></i> Recent Notifications
        </h3>
        
        <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 20px;">
            <?php while ($notification = $notifications->fetch_assoc()): ?>
                <div style="padding: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); 
                     <?php echo !$notification['is_read'] ? 'background: rgba(102, 126, 234, 0.1);' : ''; ?>">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="color: white; margin: 0 0 5px 0;"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <small style="color: rgba(255, 255, 255, 0.6);">
                                <i class="fas fa-clock"></i> <?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?>
                            </small>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                            <span style="background: #667eea; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem;">
                                New
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    
    <!-- Dashboard Container -->
    <div class="dashboard-container">
        <!-- Dashboard Card -->
        <div class="dashboard-card">
            <!-- Header -->
            <div class="dashboard-header">
                <div>
                    <h1 style="color: white; margin-bottom: 10px;">Receiver Dashboard</h1>
                    <span class="user-role">Money Receiver</span>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['email']; ?></div>
                        <a href="logout.php" class="btn btn-danger" style="padding: 8px 20px; font-size: 0.9rem;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Alerts -->
            <?php if (isset($_GET['distributed'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Success!</strong> Payments distributed successfully. Team marked as completed.
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $teams->num_rows; ?></div>
                    <div class="stat-label">Active Teams</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-number">
                        <?php
                        $total_amount = 0;
                        $teams->data_seek(0);
                        while ($team = $teams->fetch_assoc()) {
                            $total_amount += $functions->getTotalDeposits($team['id']);
                        }
                        echo '$' . number_format($total_amount, 0);
                        ?>
                    </div>
                    <div class="stat-label">Total to Distribute</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number"><?php echo $completed_teams->num_rows; ?></div>
                    <div class="stat-label">Completed Teams</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="stat-number">
                        <?php
                        $total_members = 0;
                        $teams->data_seek(0);
                        while ($team = $teams->fetch_assoc()) {
                            $stats = $functions->getTeamStatistics($team['id']);
                            $total_members += $stats['total_members'] ?? 0;
                        }
                        echo $total_members;
                        ?>
                    </div>
                    <div class="stat-label">Total Members</div>
                </div>
            </div>
            
            <!-- Active Teams -->
            <h2 style="color: white; margin: 40px 0 20px 0;">Your Teams</h2>
            
            <?php if ($teams->num_rows > 0): ?>
                <div class="team-grid">
                    <?php while ($team = $teams->fetch_assoc()): 
                        $team_stats = $functions->getTeamStatistics($team['id']);
                        $total_deposits = $functions->getTotalDeposits($team['id']);
                        $days_left = max(0, floor((strtotime($team['end_date']) - time()) / (60 * 60 * 24)));
                    ?>
                        <div class="team-card">
                            <h3><?php echo htmlspecialchars($team['name']); ?></h3>
                            <div class="team-meta">
                                <p><i class="fas fa-dollar-sign"></i> Total: $<?php echo number_format($total_deposits, 2); ?></p>
                                <p><i class="fas fa-users"></i> Members: <?php echo $team_stats['total_members'] ?? 0; ?></p>
                                <p><i class="fas fa-calendar"></i> Ends: <?php echo date('M d, Y', strtotime($team['end_date'])); ?></p>
                                <p><i class="fas fa-clock"></i> Days left: <?php echo $days_left; ?></p>
                            </div>
                            
                            <!-- Progress -->
                            <div style="margin: 20px 0;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <span style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">Progress</span>
                                    <span style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;"><?php echo $days_left; ?>d left</span>
                                </div>
                                <div style="width: 100%; height: 6px; background: rgba(255, 255, 255, 0.1); border-radius: 3px; overflow: hidden;">
                                    <?php
                                    $total_days = (strtotime($team['end_date']) - strtotime($team['start_date'])) / (60 * 60 * 24);
                                    $progress = $total_days > 0 ? (($total_days - $days_left) / $total_days) * 100 : 0;
                                    ?>
                                    <div style="width: <?php echo min(100, $progress); ?>%; height: 100%; background: linear-gradient(90deg, #667eea, #764ba2); border-radius: 3px;"></div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                <?php if ($days_left <= 0): ?>
                                    <a href="?distribute=<?php echo $team['id']; ?>" class="btn btn-success" style="flex: 1; padding: 10px 15px;">
                                        <i class="fas fa-money-check-alt"></i> Distribute Funds
                                    </a>
                                <?php else: ?>
                                    <button class="btn" style="flex: 1; padding: 10px 15px; background: rgba(255, 255, 255, 0.1);" disabled>
                                        <i class="fas fa-clock"></i> Ends in <?php echo $days_left; ?> days
                                    </button>
                                <?php endif; ?>
                                
                                <a href="team_details.php?id=<?php echo $team['id']; ?>" class="btn" style="padding: 10px 15px;">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px 20px; color: rgba(255, 255, 255, 0.7);">
                    <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 15px;">No Teams Assigned</h3>
                    <p style="margin-bottom: 25px;">
                        You haven't been assigned as receiver for any teams yet.
                        Team chiefs will assign you when they create their teams.
                    </p>
                    <a href="dashboard.php" class="btn">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            <?php endif; ?>
            
            <!-- Payment Instructions -->
            <div style="background: rgba(255, 255, 255, 0.08); border-radius: 15px; padding: 30px; margin-top: 40px;">
                <h3 style="color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-graduation-cap" style="color: #a5b4fc;"></i> Receiver Instructions
                </h3>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-1"></i>
                            </div>
                            <h4 style="color: white;">Wait for Team Completion</h4>
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); line-height: 1.6;">
                            Teams must complete their full duration before you can distribute funds.
                            The "Distribute Funds" button will activate automatically when the team ends.
                        </p>
                    </div>
                    
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-2"></i>
                            </div>
                            <h4 style="color: white;">Review Member Contributions</h4>
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); line-height: 1.6;">
                            Before distributing, review each member's total deposits.
                            Members receive exactly what they contributed - no more, no less.
                        </p>
                    </div>
                    
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-3"></i>
                            </div>
                            <h4 style="color: white;">Distribute Fairly</h4>
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); line-height: 1.6;">
                            Use the system to distribute funds to each member based on their contributions.
                            Keep records of all transactions for transparency.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Completed Teams -->
            <?php if ($completed_teams->num_rows > 0): ?>
                <h2 style="color: white; margin: 40px 0 20px 0;">Completed Teams</h2>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Team Name</th>
                                <th>End Date</th>
                                <th>Total Distributed</th>
                                <th>Members</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($team = $completed_teams->fetch_assoc()): 
                                $team_stats = $functions->getTeamStatistics($team['id']);
                                $total_deposits = $functions->getTotalDeposits($team['id']);
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600; color: white;">
                                            <?php echo htmlspecialchars($team['name']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($team['end_date'])); ?></td>
                                    <td>$<?php echo number_format($total_deposits, 2); ?></td>
                                    <td><?php echo $team_stats['total_members'] ?? 0; ?></td>
                                    <td>
                                        <span class="status status-paid">Completed</span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <!-- Navigation -->
            <div style="display: flex; gap: 15px; margin-top: 40px; flex-wrap: wrap;">
                <a href="dashboard.php" class="btn" style="flex: 1;">
                    <i class="fas fa-tachometer-alt"></i> Main Dashboard
                </a>
                <a href="#" class="btn" style="background: rgba(255, 255, 255, 0.1);">
                    <i class="fas fa-file-invoice-dollar"></i> Payment Reports
                </a>
                <a href="#" class="btn" style="background: rgba(255, 255, 255, 0.1);">
                    <i class="fas fa-question-circle"></i> Help
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Confirm distribution
        document.querySelectorAll('a[href*="distribute="]').forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to distribute funds for this team? This will mark the team as completed and notify all members.')) {
                    e.preventDefault();
                }
            });
        });
        
        // Animate progress bars
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('div[style*="background: linear-gradient(90deg, #667eea, #764ba2)"]');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                
                setTimeout(() => {
                    bar.style.transition = 'width 1.5s ease-in-out';
                    bar.style.width = width;
                }, 300);
            });
        });
    </script>
</body>
</html>
