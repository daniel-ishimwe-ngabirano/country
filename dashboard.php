<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_teams = $functions->getUserTeams($user_id);
$user_stats = $functions->getUserStatistics($user_id);

// Get pending invitations for chiefs
$pending_invites = 0;
if ($user_role == 'chief') {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT COUNT(*) as pending_invites 
        FROM invitations i
        JOIN teams t ON i.team_id = t.id
        WHERE t.chief_id = ? AND i.status = 'pending' AND i.expires_at > NOW()
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $invites_result = $stmt->get_result()->fetch_assoc();
    $pending_invites = $invites_result['pending_invites'] ?? 0;
}

// Get pending cash approvals for chiefs
$pending_cash = 0;
if ($user_role == 'chief') {
    $pending_cash_result = $functions->getPendingCashApprovals($user_id);
    $pending_cash = $pending_cash_result->num_rows;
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
    <title>INd-Cooperative | Dashboard</title>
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
                    <h1 style="color: white; margin-bottom: 10px;">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
                    <span class="user-role"><?php echo ucfirst($user_role); ?></span>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                        <a href="logout.php" class="btn btn-danger" style="padding: 8px 20px; font-size: 0.9rem;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $user_teams->num_rows; ?></div>
                    <div class="stat-label">Active Teams</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($user_stats['total_amount'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Deposits</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number"><?php echo $user_stats['total_deposits'] ?? 0; ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($user_stats['avg_deposit'] ?? 0, 2); ?></div>
                    <div class="stat-label">Average Deposit</div>
                </div>
            </div>
            
            <!-- Pending Invitations Notification -->
            <?php if ($user_role == 'chief' && $pending_invites > 0): ?>
                <div style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border-radius: 15px; padding: 20px; margin: 30px 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <i class="fas fa-envelope" style="font-size: 1.5rem; color: white;"></i>
                            <div>
                                <h3 style="color: white; margin: 0;">You have <?php echo $pending_invites; ?> pending invitations</h3>
                                <p style="color: rgba(255, 255, 255, 0.9); margin: 5px 0 0 0;">Invite more members to grow your teams</p>
                            </div>
                        </div>
                        <a href="?view=invitations" class="btn" style="background: white; color: #fa709a;">
                            <i class="fas fa-eye"></i> View All
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Cash Approval Notification -->
            <?php if ($user_role == 'chief' && $pending_cash > 0): ?>
                <div style="background: linear-gradient(135deg, #f5576c 0%, #fa709a 100%); border-radius: 15px; padding: 20px; margin: 30px 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <i class="fas fa-money-bill-wave" style="font-size: 1.5rem; color: white;"></i>
                            <div>
                                <h3 style="color: white; margin: 0;">You have <?php echo $pending_cash; ?> cash payments to approve</h3>
                                <p style="color: rgba(255, 255, 255, 0.9); margin: 5px 0 0 0;">Members have submitted cash deposits that need verification</p>
                            </div>
                        </div>
                        <a href="cash_approvals.php" class="btn" style="background: white; color: #f5576c;">
                            <i class="fas fa-check-circle"></i> Review Now
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div style="display: flex; gap: 15px; margin: 30px 0; flex-wrap: wrap;">
                <?php if ($user_role == 'chief'): ?>
                    <a href="create_team.php" class="btn btn-success">
                        <i class="fas fa-plus-circle"></i> Create New Team
                    </a>
                    
                    <?php if ($pending_cash > 0): ?>
                        <a href="cash_approvals.php" class="btn" style="background: linear-gradient(135deg, #f5576c 0%, #fa709a 100%);">
                            <i class="fas fa-money-bill-wave"></i> Approve Cash Payments
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($user_role == 'member'): ?>
                    <?php if ($user_teams->num_rows > 0): ?>
                        <?php 
                        $user_teams->data_seek(0);
                        $first_team = $user_teams->fetch_assoc();
                        ?>
                        <a href="member_deposit.php?team_id=<?php echo $first_team['id']; ?>" class="btn">
                            <i class="fas fa-money-bill-wave"></i> Make Deposit
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($user_role == 'receiver'): ?>
                    <a href="receiver_dashboard.php" class="btn">
                        <i class="fas fa-money-check-alt"></i> Receiver Dashboard
                    </a>
                <?php endif; ?>
            </div>
            
            <!-- Teams Section -->
            <h2 style="color: white; margin: 40px 0 20px 0;">Your Teams</h2>
            
            <?php if ($user_teams->num_rows > 0): ?>
                <div class="team-grid">
                    <?php while ($team = $user_teams->fetch_assoc()): 
                        $team_stats = $functions->getTeamStatistics($team['id']);
                    ?>
                        <div class="team-card">
                            <h3><?php echo htmlspecialchars($team['name']); ?></h3>
                            <div class="team-meta">
                                <p><i class="fas fa-dollar-sign"></i> Deposit: $<?php echo number_format($team['deposit_amount'], 2); ?> <?php echo $team['frequency']; ?></p>
                                <p><i class="fas fa-clock"></i> Duration: <?php echo $team['duration_weeks']; ?> weeks</p>
                                <p><i class="fas fa-calendar"></i> Ends: <?php echo date('M d, Y', strtotime($team['end_date'])); ?></p>
                                <p><i class="fas fa-users"></i> Members: <?php echo $team_stats['total_members'] ?? 0; ?></p>
                            </div>
                            
                            <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                                <?php if ($user_role == 'chief'): ?>
                                    <a href="team_details.php?id=<?php echo $team['id']; ?>" class="btn" style="padding: 10px 20px; font-size: 0.9rem;">
                                        <i class="fas fa-cog"></i> Manage
                                    </a>
                                    <a href="invites.php?team_id=<?php echo $team['id']; ?>" class="btn btn-success" style="padding: 10px 20px; font-size: 0.9rem;">
                                        <i class="fas fa-user-plus"></i> Invite
                                    </a>
                                <?php else: ?>
                                    <a href="member_deposit.php?team_id=<?php echo $team['id']; ?>" class="btn btn-success" style="padding: 10px 20px; font-size: 0.9rem;">
                                        <i class="fas fa-money-bill-wave"></i> Deposit
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($user_role == 'member'): ?>
                                    <?php 
                                    $deposits = $functions->getTeamDeposits($team['id'], $user_id);
                                    $total_deposited = 0;
                                    while ($deposit = $deposits->fetch_assoc()) {
                                        $total_deposited += $deposit['amount'];
                                    }
                                    ?>
                                    <div style="background: rgba(255, 255, 255, 0.1); padding: 10px 15px; border-radius: 10px; font-size: 0.9rem;">
                                        <i class="fas fa-wallet"></i> $<?php echo number_format($total_deposited, 2); ?> deposited
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px 20px; color: rgba(255, 255, 255, 0.7);">
                    <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="color: rgba(255, 255, 255, 0.9); margin-bottom: 15px;">No Teams Yet</h3>
                    <p style="margin-bottom: 25px;">
                        <?php if ($user_role == 'chief'): ?>
                            Start by creating your first team and inviting members to join.
                        <?php else: ?>
                            You haven't joined any teams yet. Wait for a team chief to invite you.
                        <?php endif; ?>
                    </p>
                    <?php if ($user_role == 'chief'): ?>
                        <a href="create_team.php" class="btn btn-success">
                            <i class="fas fa-plus-circle"></i> Create Your First Team
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Recent Activity -->
            <?php if ($user_role == 'member'): 
                $recent_deposits = $functions->getMemberDepositHistory($user_id);
                if ($recent_deposits->num_rows > 0): ?>
                    <h2 style="color: white; margin: 40px 0 20px 0;">Recent Activity</h2>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Team</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $count = 0;
                                while ($deposit = $recent_deposits->fetch_assoc()): 
                                    if ($count >= 5) break;
                                    $count++;
                                ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($deposit['deposit_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($deposit['team_name']); ?></td>
                                        <td>$<?php echo number_format($deposit['amount'], 2); ?></td>
                                        <td>
                                            <?php if ($deposit['payment_method_name']): ?>
                                                <?php echo htmlspecialchars($deposit['payment_method_name']); ?>
                                            <?php else: ?>
                                                <span style="color: rgba(255, 255, 255, 0.5);">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($deposit['status'] == 'paid'): ?>
                                                <span class="status status-paid">Paid</span>
                                            <?php elseif ($deposit['status'] == 'pending'): ?>
                                                <span class="status status-pending">Pending</span>
                                            <?php else: ?>
                                                <span class="status status-missed">Missed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <!-- Show message when no activity -->
                    <div style="text-align: center; padding: 30px; color: rgba(255, 255, 255, 0.5); margin-top: 40px;">
                        <i class="fas fa-history" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                        <h3 style="color: rgba(255, 255, 255, 0.7); margin-bottom: 10px;">No Recent Activity</h3>
                        <p>Make your first deposit to get started!</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Upcoming Deposits (for members) -->
            <?php if ($user_role == 'member'): 
                $upcoming_deposits = $functions->getUpcomingDeposits($user_id);
                if ($upcoming_deposits->num_rows > 0): ?>
                    <h2 style="color: white; margin: 40px 0 20px 0;">Upcoming Deposits</h2>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Due Date</th>
                                    <th>Team</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($deposit = $upcoming_deposits->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($deposit['due_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($deposit['team_name']); ?></td>
                                        <td>$<?php echo number_format($deposit['deposit_amount'], 2); ?></td>
                                        <td>
                                            <span class="status status-pending">Due Soon</span>
                                        </td>
                                        <td>
                                            <a href="member_deposit.php?team_id=<?php echo $deposit['team_id']; ?>" class="btn" style="padding: 5px 15px; font-size: 0.8rem;">
                                                <i class="fas fa-money-bill-wave"></i> Pay Now
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Quick Tips -->
            <div style="background: rgba(255, 255, 255, 0.05); border-radius: 15px; padding: 25px; margin-top: 40px;">
                <h3 style="color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-lightbulb" style="color: #fa709a;"></i> Quick Tips
                </h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class="fas fa-bell" style="color: #667eea;"></i>
                            <h4 style="color: white;">Stay Updated</h4>
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5;">
                            Check your dashboard regularly for team updates and deposit reminders.
                        </p>
                    </div>
                    
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class="fas fa-calendar-check" style="color: #43e97b;"></i>
                            <h4 style="color: white;">Timely Deposits</h4>
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5;">
                            Make deposits on time to avoid penalties and keep your team running smoothly.
                        </p>
                    </div>
                    
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class="fas fa-users" style="color: #a5b4fc;"></i>
                            <h4 style="color: white;">Team Communication</h4>
                        </div>
                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5;">
                            Keep in touch with your team chief and members for any schedule changes.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Support Section -->
            <div style="text-align: center; margin-top: 50px; padding-top: 30px; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                <p style="color: rgba(255, 255, 255, 0.6); margin-bottom: 20px;">
                    Need help? Contact our support team
                </p>
                <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                    <a href="mailto:support@ind-cooperative.com" class="btn" style="padding: 10px 20px; font-size: 0.9rem;">
                        <i class="fas fa-envelope"></i> Email Support
                    </a>
                    <a href="#" class="btn" style="padding: 10px 20px; font-size: 0.9rem; background: rgba(255, 255, 255, 0.1);">
                        <i class="fas fa-question-circle"></i> FAQ
                    </a>
                    <a href="#" class="btn" style="padding: 10px 20px; font-size: 0.9rem; background: rgba(255, 255, 255, 0.1);">
                        <i class="fas fa-book"></i> User Guide
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Animate stats on load
        document.addEventListener('DOMContentLoaded', function() {
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const finalValue = stat.textContent;
                const isCurrency = finalValue.includes('$');
                const numericValue = parseFloat(finalValue.replace(/[^0-9.]/g, ''));
                
                if (isNaN(numericValue)) return;
                
                stat.textContent = isCurrency ? '$0.00' : '0';
                
                let current = 0;
                const increment = numericValue / 100;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= numericValue) {
                        stat.textContent = finalValue;
                        clearInterval(timer);
                    } else {
                        if (isCurrency) {
                            stat.textContent = '$' + current.toFixed(2);
                        } else {
                            stat.textContent = Math.floor(current);
                        }
                    }
                }, 20);
            });
            
            // Add hover effects to team cards
            const teamCards = document.querySelectorAll('.team-card');
            teamCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
        
        // Auto-refresh page every 5 minutes for updates
        setTimeout(() => {
            window.location.reload();
        }, 5 * 60 * 1000); // 5 minutes
    </script>
</body>
</html>