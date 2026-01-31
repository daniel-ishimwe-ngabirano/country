
<?php
require_once 'config/database.php';

class CooperativeFunctions {
    private $conn;
    
    public function __construct() {
        $this->conn = getConnection();
    }

    
    
    public function createTeam($name, $chief_id, $deposit_amount, $frequency, $duration_weeks, $receiver_id = null) {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+$duration_weeks weeks"));
        
        $stmt = $this->conn->prepare("INSERT INTO teams (name, chief_id, receiver_id, deposit_amount, frequency, duration_weeks, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siisdiss", $name, $chief_id, $receiver_id, $deposit_amount, $frequency, $duration_weeks, $start_date, $end_date);
        
        if ($stmt->execute()) {
            $team_id = $this->conn->insert_id;
            $this->addTeamMember($team_id, $chief_id);
            return $team_id;
        }
        return false;
    }
    
    public function addTeamMember($team_id, $user_id) {
        $stmt = $this->conn->prepare("INSERT INTO team_members (team_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $team_id, $user_id);
        return $stmt->execute();
    }
    
    public function recordDeposit($team_id, $user_id, $amount) {
        $deposit_date = date('Y-m-d');

        
        
        $team = $this->getTeam($team_id);
        if ($team['frequency'] == 'daily') {
            $due_date = date('Y-m-d', strtotime('+1 day'));
        } elseif ($team['frequency'] == 'weekly') {
            $due_date = date('Y-m-d', strtotime('+1 week'));
        } else {
            $due_date = date('Y-m-d', strtotime('+1 month'));
        }
        
        $stmt = $this->conn->prepare("INSERT INTO deposits (team_id, user_id, amount, deposit_date, due_date, status) VALUES (?, ?, ?, ?, ?, 'paid')");
        $stmt->bind_param("iidss", $team_id, $user_id, $amount, $deposit_date, $due_date);
        return $stmt->execute();
    }
    
    public function getTeam($team_id) {
        $stmt = $this->conn->prepare("SELECT * FROM teams WHERE id = ?");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getUserTeams($user_id) {
        $stmt = $this->conn->prepare("
            SELECT t.* FROM teams t 
            JOIN team_members tm ON t.id = tm.team_id 
            WHERE tm.user_id = ? AND t.status = 'active'
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getTeamMembers($team_id) {
        $stmt = $this->conn->prepare("
            SELECT u.*, 
                   (SELECT SUM(amount) FROM deposits WHERE user_id = u.id AND team_id = ? AND status = 'paid') as total_deposited,
                   (SELECT COUNT(*) FROM deposits WHERE user_id = u.id AND team_id = ? AND status = 'missed') as missed_deposits
            FROM users u 
            JOIN team_members tm ON u.id = tm.user_id 
            WHERE tm.team_id = ?
        ");
        $stmt->bind_param("iii", $team_id, $team_id, $team_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getDepositSummary($team_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                u.first_name, u.last_name,
                COUNT(d.id) as total_deposits,
                SUM(CASE WHEN d.status = 'paid' THEN d.amount ELSE 0 END) as total_paid,
                SUM(CASE WHEN d.status = 'missed' THEN 1 ELSE 0 END) as missed_count,
                MAX(d.due_date) as last_due_date
            FROM users u
            JOIN team_members tm ON u.id = tm.user_id
            LEFT JOIN deposits d ON u.id = d.user_id AND d.team_id = ?
            WHERE tm.team_id = ?
            GROUP BY u.id
        ");
        $stmt->bind_param("ii", $team_id, $team_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function distributePayments($team_id, $receiver_id) {
        $members = $this->getTeamMembers($team_id);
        $team = $this->getTeam($team_id);
        
        while ($member = $members->fetch_assoc()) {
            $stmt = $this->conn->prepare("
                INSERT INTO payments (team_id, receiver_id, member_id, amount, payment_date, status) 
                VALUES (?, ?, ?, ?, NOW(), 'completed')
            ");
            $total_deposited = $member['total_deposited'] ?? 0;
            $stmt->bind_param("iiid", $team_id, $receiver_id, $member['id'], $total_deposited);
            $stmt->execute();
        }
        
        $stmt = $this->conn->prepare("UPDATE teams SET status = 'completed' WHERE id = ?");
        $stmt->bind_param("i", $team_id);
        return $stmt->execute();
    }
    
    public function getCompletedTeams() {
        $stmt = $this->conn->prepare("SELECT * FROM teams WHERE status = 'completed'");
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getActiveTeams() {
        $stmt = $this->conn->prepare("SELECT * FROM teams WHERE status = 'active'");
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getTeamDeposits($team_id, $user_id = null) {
        if ($user_id) {
            $stmt = $this->conn->prepare("
                SELECT d.*, p.name as payment_method_name 
                FROM deposits d
                LEFT JOIN payment_methods p ON d.payment_method_id = p.id
                WHERE d.team_id = ? AND d.user_id = ? 
                ORDER BY d.deposit_date DESC
            ");
            $stmt->bind_param("ii", $team_id, $user_id);
        } else {
            $stmt = $this->conn->prepare("
                SELECT d.*, p.name as payment_method_name 
                FROM deposits d
                LEFT JOIN payment_methods p ON d.payment_method_id = p.id
                WHERE d.team_id = ? 
                ORDER BY d.deposit_date DESC
            ");
            $stmt->bind_param("i", $team_id);
        }
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getTotalDeposits($team_id) {
        $stmt = $this->conn->prepare("
            SELECT SUM(amount) as total FROM deposits 
            WHERE team_id = ? AND status = 'paid'
        ");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'] ?? 0;
    }
    
    public function deleteTeam($team_id) {
        $this->conn->begin_transaction();
        
        try {
            $stmt = $this->conn->prepare("DELETE FROM deposits WHERE team_id = ?");
            $stmt->bind_param("i", $team_id);
            $stmt->execute();
            
            $stmt = $this->conn->prepare("DELETE FROM payments WHERE team_id = ?");
            $stmt->bind_param("i", $team_id);
            $stmt->execute();
            
            $stmt = $this->conn->prepare("DELETE FROM team_members WHERE team_id = ?");
            $stmt->bind_param("i", $team_id);
            $stmt->execute();
            
            $stmt = $this->conn->prepare("DELETE FROM invitations WHERE team_id = ?");
            $stmt->bind_param("i", $team_id);
            $stmt->execute();
            
            $stmt = $this->conn->prepare("DELETE FROM teams WHERE id = ?");
            $stmt->bind_param("i", $team_id);
            $stmt->execute();
            
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    public function getTeamsByReceiver($receiver_id) {
        $stmt = $this->conn->prepare("
            SELECT * FROM teams 
            WHERE receiver_id = ? AND status = 'active'
        ");
        $stmt->bind_param("i", $receiver_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function updateDepositStatus($deposit_id, $status) {
        $stmt = $this->conn->prepare("
            UPDATE deposits SET status = ? WHERE id = ?
        ");
        $stmt->bind_param("si", $status, $deposit_id);
        return $stmt->execute();
    }
    
    public function getMemberDepositHistory($user_id, $team_id = null) {
        if ($team_id) {
            $stmt = $this->conn->prepare("
                SELECT d.*, t.name as team_name, p.name as payment_method_name
                FROM deposits d
                JOIN teams t ON d.team_id = t.id
                LEFT JOIN payment_methods p ON d.payment_method_id = p.id
                WHERE d.user_id = ? AND d.team_id = ?
                ORDER BY d.deposit_date DESC
            ");
            $stmt->bind_param("ii", $user_id, $team_id);
        } else {
            $stmt = $this->conn->prepare("
                SELECT d.*, t.name as team_name, p.name as payment_method_name
                FROM deposits d
                JOIN teams t ON d.team_id = t.id
                LEFT JOIN payment_methods p ON d.payment_method_id = p.id
                WHERE d.user_id = ?
                ORDER BY d.deposit_date DESC
            ");
            $stmt->bind_param("i", $user_id);
        }
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getTeamStatistics($team_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(DISTINCT tm.user_id) as total_members,
                COUNT(d.id) as total_deposits,
                SUM(CASE WHEN d.status = 'paid' THEN d.amount ELSE 0 END) as total_amount,
                AVG(CASE WHEN d.status = 'paid' THEN d.amount ELSE 0 END) as avg_deposit
            FROM team_members tm
            LEFT JOIN deposits d ON tm.user_id = d.user_id AND tm.team_id = d.team_id
            WHERE tm.team_id = ?
        ");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getUserStatistics($user_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(DISTINCT tm.team_id) as total_teams,
                COUNT(d.id) as total_deposits,
                SUM(d.amount) as total_amount,
                AVG(d.amount) as avg_deposit
            FROM team_members tm
            LEFT JOIN deposits d ON tm.user_id = d.user_id AND tm.team_id = d.team_id
            WHERE tm.user_id = ? AND d.status = 'paid'
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function searchUsers($search_term) {
        $search_term = "%" . $search_term . "%";
        $stmt = $this->conn->prepare("
            SELECT * FROM users 
            WHERE email LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ?
        ");
        $stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function inviteToTeam($team_id, $email) {
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            return $this->addTeamMember($team_id, $user['id']);
        }
        return false;
    }
    
    public function removeTeamMember($team_id, $user_id) {
        $team = $this->getTeam($team_id);
        if ($team['chief_id'] == $user_id) {
            return false;
        }
        
        $stmt = $this->conn->prepare("DELETE FROM team_members WHERE team_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $team_id, $user_id);
        return $stmt->execute();
    }
    
    public function updateTeam($team_id, $name, $deposit_amount, $frequency, $duration_weeks) {
        $stmt = $this->conn->prepare("
            UPDATE teams 
            SET name = ?, deposit_amount = ?, frequency = ?, duration_weeks = ? 
            WHERE id = ?
        ");
        $stmt->bind_param("sdsii", $name, $deposit_amount, $frequency, $duration_weeks, $team_id);
        return $stmt->execute();
    }
    
    public function getOverdueDeposits($team_id = null) {
        $current_date = date('Y-m-d');
        
        if ($team_id) {
            $stmt = $this->conn->prepare("
                SELECT d.*, u.first_name, u.last_name, t.name as team_name
                FROM deposits d
                JOIN users u ON d.user_id = u.id
                JOIN teams t ON d.team_id = t.id
                WHERE d.due_date < ? AND d.status = 'pending' AND d.team_id = ?
            ");
            $stmt->bind_param("si", $current_date, $team_id);
        } else {
            $stmt = $this->conn->prepare("
                SELECT d.*, u.first_name, u.last_name, t.name as team_name
                FROM deposits d
                JOIN users u ON d.user_id = u.id
                JOIN teams t ON d.team_id = t.id
                WHERE d.due_date < ? AND d.status = 'pending'
            ");
            $stmt->bind_param("s", $current_date);
        }
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getUpcomingDeposits($user_id) {
        $current_date = date('Y-m-d');
        $next_week = date('Y-m-d', strtotime('+7 days'));
        
        $stmt = $this->conn->prepare("
            SELECT d.*, t.name as team_name, t.deposit_amount
            FROM deposits d
            JOIN teams t ON d.team_id = t.id
            WHERE d.user_id = ? AND d.due_date BETWEEN ? AND ? AND d.status = 'pending'
            ORDER BY d.due_date ASC
        ");
        $stmt->bind_param("iss", $user_id, $current_date, $next_week);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function markMissedDeposits() {
        $current_date = date('Y-m-d');
        $stmt = $this->conn->prepare("
            UPDATE deposits 
            SET status = 'missed' 
            WHERE due_date < ? AND status = 'pending'
        ");
        $stmt->bind_param("s", $current_date);
        return $stmt->execute();
    }
    
    public function getNotifications($user_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                'deposit_due' as type,
                d.due_date,
                t.name as team_name,
                'You have a deposit due' as message
            FROM deposits d
            JOIN teams t ON d.team_id = t.id
            WHERE d.user_id = ? AND d.due_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND d.status = 'pending'
            
            UNION ALL
            
            SELECT 
                'team_ending' as type,
                t.end_date,
                t.name as team_name,
                CONCAT('Team ', t.name, ' is ending soon') as message
            FROM teams t
            JOIN team_members tm ON t.id = tm.team_id
            WHERE tm.user_id = ? AND t.end_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND t.status = 'active'
            
            ORDER BY due_date ASC
        ");
        $stmt->bind_param("ii", $user_id, $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getPaymentHistory($team_id) {
        $stmt = $this->conn->prepare("
            SELECT p.*, u.first_name, u.last_name 
            FROM payments p
            JOIN users u ON p.member_id = u.id
            WHERE p.team_id = ?
            ORDER BY p.payment_date DESC
        ");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    // Invitation Functions
    public function sendInvitation($team_id, $email, $inviter_id) {
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        $stmt = $this->conn->prepare("
            INSERT INTO invitations (team_id, email, token, inviter_id, expires_at, status) 
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("issis", $team_id, $email, $token, $inviter_id, $expires_at);
        
        if ($stmt->execute()) {
            $this->sendInvitationEmail($email, $team_id, $token);
            return $token;
        }
        return false;
    }
    
    public function sendInvitationEmail($email, $team_id, $token) {
        $team = $this->getTeam($team_id);
        $invite_link = "http://" . $_SERVER['HTTP_HOST'] . "/join.php?team=$team_id&token=$token";
        
        $subject = "You've been invited to join " . $team['name'] . " on INd-Cooperative";
        $message = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                    .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                    .btn { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                    .team-info { background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #667eea; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Team Invitation</h1>
                        <p>INd-Cooperative</p>
                    </div>
                    <div class='content'>
                        <h2>You've been invited!</h2>
                        <p>You've been invited to join the cooperative team:</p>
                        
                        <div class='team-info'>
                            <h3>{$team['name']}</h3>
                            <p><strong>Deposit:</strong> \${$team['deposit_amount']} {$team['frequency']}</p>
                            <p><strong>Duration:</strong> {$team['duration_weeks']} weeks</p>
                            <p><strong>Ends:</strong> " . date('M d, Y', strtotime($team['end_date'])) . "</p>
                        </div>
                        
                        <p>Click the button below to accept this invitation:</p>
                        <a href='$invite_link' class='btn'>Accept Invitation</a>
                        
                        <p style='color: #666; font-size: 14px;'>
                            If the button doesn't work, copy and paste this link in your browser:<br>
                            <code style='background: #eee; padding: 5px; border-radius: 3px;'>$invite_link</code>
                        </p>
                        
                        <p style='margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px; color: #666; font-size: 12px;'>
                            This invitation will expire in 7 days. If you didn't expect this invitation, you can safely ignore this email.
                        </p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: INd-Cooperative <noreply@ind-cooperative.com>" . "\r\n";
        
        // For testing, log instead of sending
        error_log("Invitation email to: $email - Link: $invite_link");
        return true;
    }
    
    public function getPendingInvitations($team_id) {
        $stmt = $this->conn->prepare("
            SELECT i.*, u.first_name as inviter_name 
            FROM invitations i
            LEFT JOIN users u ON i.inviter_id = u.id
            WHERE i.team_id = ? AND i.status = 'pending' AND i.expires_at > NOW()
        ");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function acceptInvitation($token, $user_id) {
        $stmt = $this->conn->prepare("
            SELECT i.*, t.status as team_status 
            FROM invitations i
            JOIN teams t ON i.team_id = t.id
            WHERE i.token = ? AND i.status = 'pending' AND i.expires_at > NOW()
        ");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $invitation = $stmt->get_result()->fetch_assoc();
        
        if (!$invitation) {
            return false;
        }
        
        if ($invitation['team_status'] != 'active') {
            return false;
        }
        
        $check_stmt = $this->conn->prepare("
            SELECT * FROM team_members 
            WHERE team_id = ? AND user_id = ?
        ");
        $check_stmt->bind_param("ii", $invitation['team_id'], $user_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $this->updateInvitationStatus($token, 'already_member');
            return false;
        }
        
        if ($this->addTeamMember($invitation['team_id'], $user_id)) {
            $this->updateInvitationStatus($token, 'accepted');
            return true;
        }
        
        return false;
    }
    
    private function updateInvitationStatus($token, $status) {
        $stmt = $this->conn->prepare("
            UPDATE invitations SET status = ?, accepted_at = NOW() WHERE token = ?
        ");
        $stmt->bind_param("ss", $status, $token);
        return $stmt->execute();
    }
    
    public function cancelInvitation($invitation_id, $inviter_id) {
        $stmt = $this->conn->prepare("
            UPDATE invitations SET status = 'cancelled' 
            WHERE id = ? AND inviter_id = ? AND status = 'pending'
        ");
        $stmt->bind_param("ii", $invitation_id, $inviter_id);
        return $stmt->execute();
    }
    
    public function getInvitationStats($team_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN status = 'accepted' THEN 1 END) as accepted,
                COUNT(CASE WHEN status = 'expired' THEN 1 END) as expired,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled
            FROM invitations 
            WHERE team_id = ?
        ");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getUserInvitations($user_id) {
        $stmt = $this->conn->prepare("
            SELECT i.*, t.name as team_name, u.first_name as inviter_name 
            FROM invitations i
            JOIN teams t ON i.team_id = t.id
            JOIN users u ON i.inviter_id = u.id
            WHERE i.email = (SELECT email FROM users WHERE id = ?) 
            AND i.status = 'pending' 
            AND i.expires_at > NOW()
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    // ============================
    // REAL PAYMENT SYSTEM FUNCTIONS
    // ============================
    
    public function getPaymentMethods() {
        $stmt = $this->conn->prepare("SELECT * FROM payment_methods WHERE is_active = TRUE");
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function validatePhoneNumber($phone, $network) {
        // Remove spaces and special characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Validate based on network
        switch($network) {
            case 'MTN':
                // MTN: +25677, +25678, +25676, +25679
                if (preg_match('/^(256|0)(77|78|76|79)\d{7}$/', $phone)) {
                    return '256' . substr($phone, -9);
                }
                break;
            case 'Airtel':
                // Airtel: +25670, +25675, +25674, +25671
                if (preg_match('/^(256|0)(70|75|74|71)\d{7}$/', $phone)) {
                    return '256' . substr($phone, -9);
                }
                break;
            case 'Vodacom':
                // Vodacom: +25672
                if (preg_match('/^(256|0)(72)\d{7}$/', $phone)) {
                    return '256' . substr($phone, -9);
                }
                break;
            case 'Orange':
                // Orange: +25673
                if (preg_match('/^(256|0)(73)\d{7}$/', $phone)) {
                    return '256' . substr($phone, -9);
                }
                break;
        }
        
        return false;
    }
    
    public function validateCreditCard($cardNumber) {
        // Remove spaces and dashes
        $cardNumber = preg_replace('/[^0-9]/', '', $cardNumber);
        
        // Validate length (13-19 digits)
        if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
            return false;
        }
        
        // Luhn algorithm validation
        $sum = 0;
        $reverse = strrev($cardNumber);
        
        for ($i = 0; $i < strlen($reverse); $i++) {
            $digit = intval($reverse[$i]);
            
            if ($i % 2 == 1) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            
            $sum += $digit;
        }
        
        return ($sum % 10 == 0);
    }
    
    public function getCardNetwork($cardNumber) {
        $cardNumber = preg_replace('/[^0-9]/', '', $cardNumber);
        
        // Visa: starts with 4
        if (preg_match('/^4/', $cardNumber)) {
            return 'Visa';
        }
        // Mastercard: starts with 51-55 or 2221-2720
        elseif (preg_match('/^5[1-5]/', $cardNumber) || 
                (preg_match('/^2/', $cardNumber) && 
                 (intval(substr($cardNumber, 0, 4)) >= 2221 && intval(substr($cardNumber, 0, 4)) <= 2720))) {
            return 'Mastercard';
        }
        
        return 'Unknown';
    }
    
    public function recordDepositWithPayment($team_id, $user_id, $amount, $payment_data) {
        $this->conn->begin_transaction();
        
        try {
            // Record deposit
            $deposit_date = date('Y-m-d');
            
            $team = $this->getTeam($team_id);
            if ($team['frequency'] == 'daily') {
                $due_date = date('Y-m-d', strtotime('+1 day'));
            } elseif ($team['frequency'] == 'weekly') {
                $due_date = date('Y-m-d', strtotime('+1 week'));
            } else {
                $due_date = date('Y-m-d', strtotime('+1 month'));
            }
            
            // Determine status based on payment method
            $status = 'pending';
            if (in_array($payment_data['payment_method_id'], [1, 2, 3, 4, 5])) {
                $status = 'paid'; // Mobile money and cards are auto-approved
            }
            
            // Insert deposit
            $stmt = $this->conn->prepare("
                INSERT INTO deposits (team_id, user_id, amount, deposit_date, due_date, status, 
                                      payment_method_id, payment_reference, phone_number, 
                                      card_last_four, bank_name, account_number, cash_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $payment_method_id = $payment_data['payment_method_id'];
            $payment_reference = $payment_data['payment_reference'] ?? null;
            $phone_number = $payment_data['phone_number'] ?? null;
            $card_last_four = $payment_data['card_last_four'] ?? null;
            $bank_name = $payment_data['bank_name'] ?? null;
            $account_number = $payment_data['account_number'] ?? null;
            $cash_status = ($payment_method_id == 7) ? 'pending' : null; // Cash needs approval
            
            $stmt->bind_param("iidssisssssss", 
                $team_id, $user_id, $amount, $deposit_date, $due_date, $status,
                $payment_method_id, $payment_reference, $phone_number,
                $card_last_four, $bank_name, $account_number, $cash_status
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to record deposit");
            }
            
            $deposit_id = $this->conn->insert_id;
            
            // If cash payment, create cash approval record
            if ($payment_method_id == 7) { // Cash method
                $chief_id = $team['chief_id'];
                
                $stmt = $this->conn->prepare("
                    INSERT INTO cash_approvals (deposit_id, chief_id, member_id, amount, status)
                    VALUES (?, ?, ?, ?, 'pending')
                ");
                $stmt->bind_param("iiid", $deposit_id, $chief_id, $user_id, $amount);
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to create cash approval");
                }
                
                // Send notification to chief
                $this->sendCashApprovalNotification($chief_id, $user_id, $amount, $team['name']);
            } else {
                // For non-cash payments, send notification to receiver immediately
                $this->sendDepositNotification($deposit_id);
            }
            
            $this->conn->commit();
            return $deposit_id;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Deposit recording failed: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendCashApprovalNotification($chief_id, $member_id, $amount, $team_name) {
        $member = $this->getUser($member_id);
        $member_name = $member['first_name'] . ' ' . $member['last_name'];
        
        $message = "$member_name has submitted a cash deposit of $$amount for team '$team_name'. Please verify the payment and approve it.";
        
        // In a real system, send email/SMS notification
        error_log("Cash approval needed: Chief ID: $chief_id, Member: $member_name, Amount: $$amount");
        
        return true;
    }
    
    // ============================
    // NOTIFICATION SYSTEM FUNCTIONS
    // ============================
    
    public function sendDepositNotification($deposit_id) {
        $conn = getConnection();
        
        // Get deposit details
        $stmt = $conn->prepare("
            SELECT d.*, u.first_name, u.last_name, u.email as member_email, 
                   t.name as team_name, t.receiver_id, r.email as receiver_email,
                   r.first_name as receiver_first, r.last_name as receiver_last,
                   pm.name as payment_method_name
            FROM deposits d
            JOIN users u ON d.user_id = u.id
            JOIN teams t ON d.team_id = t.id
            LEFT JOIN users r ON t.receiver_id = r.id
            LEFT JOIN payment_methods pm ON d.payment_method_id = pm.id
            WHERE d.id = ?
        ");
        $stmt->bind_param("i", $deposit_id);
        $stmt->execute();
        $deposit = $stmt->get_result()->fetch_assoc();
        
        if (!$deposit || !$deposit['receiver_id']) {
            error_log("No receiver assigned for deposit ID: $deposit_id");
            return false; // No receiver assigned
        }
        
        $receiver_email = $deposit['receiver_email'];
        $member_name = $deposit['first_name'] . ' ' . $deposit['last_name'];
        $team_name = $deposit['team_name'];
        $amount = $deposit['amount'];
        $payment_method = $deposit['payment_method_name'] ?: 'Unknown';
        $deposit_date = date('M d, Y', strtotime($deposit['deposit_date']));
        $total_balance = $this->getTotalDeposits($deposit['team_id']);
        
        // Create notification message
        $subject = "💰 New Deposit Received - Team: $team_name";
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #667eea; }
                .amount { font-size: 2rem; font-weight: bold; color: #43e97b; text-align: center; margin: 20px 0; }
                .btn { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>New Deposit Received</h1>
                    <p>INd-Cooperative</p>
                </div>
                <div class='content'>
                    <h2>Hello {$deposit['receiver_first']},</h2>
                    <p>A new deposit has been made to your team's account:</p>
                    
                    <div class='info-box'>
                        <h3>📋 Deposit Details</h3>
                        <p><strong>Team:</strong> $team_name</p>
                        <p><strong>Member:</strong> $member_name</p>
                        <p><strong>Payment Method:</strong> $payment_method</p>
                        <p><strong>Date:</strong> $deposit_date</p>
                    </div>
                    
                    <div class='amount'>
                        $$amount
                    </div>
                    
                    <div class='info-box'>
                        <h3>💰 Team Balance</h3>
                        <p><strong>New Deposit:</strong> $" . number_format($amount, 2) . "</p>
                        <p><strong>Previous Balance:</strong> $" . number_format($total_balance - $amount, 2) . "</p>
                        <p><strong>Total Balance Now:</strong> <span style='color: #43e97b; font-weight: bold;'>$" . number_format($total_balance, 2) . "</span></p>
                    </div>
                    
                    <p style='margin-top: 30px;'>
                        You can view all deposits and manage the team funds from your receiver dashboard.
                    </p>
                    
                    <div style='text-align: center; margin-top: 30px;'>
                        <a href='http://" . $_SERVER['HTTP_HOST'] . "/receiver_dashboard.php' class='btn'>
                            Go to Receiver Dashboard
                        </a>
                    </div>
                    
                    <p style='margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px; color: #666; font-size: 12px;'>
                        This is an automated notification. Please do not reply to this email.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: INd-Cooperative Deposits <deposits@ind-cooperative.com>" . "\r\n";
        
        // Send email (in production)
        if (mail($receiver_email, $subject, $message, $headers)) {
            error_log("✅ Deposit notification sent to receiver: $receiver_email");
            
            // Also log in database for tracking
            $this->logNotification($deposit['receiver_id'], 'deposit_received', 
                "New deposit of $$amount from $member_name for team '$team_name'", $deposit_id);
            
            return true;
        } else {
            error_log("❌ Failed to send deposit notification to: $receiver_email");
            // Still log notification even if email fails
            $this->logNotification($deposit['receiver_id'], 'deposit_received', 
                "New deposit of $$amount from $member_name for team '$team_name' (Email failed)", $deposit_id);
            return false;
        }
    }
    
    private function logNotification($user_id, $type, $message, $reference_id = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (user_id, type, message, reference_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("issi", $user_id, $type, $message, $reference_id);
        return $stmt->execute();
    }
    
    public function getReceiverNotifications($receiver_id) {
        $stmt = $this->conn->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->bind_param("i", $receiver_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function approveCashDeposit($deposit_id, $chief_id, $notes = null, $proof_image = null) {
        $this->conn->begin_transaction();
        
        try {
            // Update deposit
            $stmt = $this->conn->prepare("
                UPDATE deposits 
                SET status = 'paid', 
                    cash_status = 'approved',
                    cash_approved_by = ?,
                    cash_approved_at = NOW()
                WHERE id = ? AND cash_status = 'pending'
            ");
            $stmt->bind_param("ii", $chief_id, $deposit_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update deposit");
            }
            
            // Update cash approval
            $stmt = $this->conn->prepare("
                UPDATE cash_approvals 
                SET status = 'approved',
                    approved_at = NOW(),
                    notes = ?,
                    proof_image = ?
                WHERE deposit_id = ?
            ");
            $stmt->bind_param("ssi", $notes, $proof_image, $deposit_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update cash approval");
            }
            
            // Send notification to receiver after cash approval
            $this->sendDepositNotification($deposit_id);
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Cash approval failed: " . $e->getMessage());
            return false;
        }
    }
    
    public function rejectCashDeposit($deposit_id, $chief_id, $notes) {
        $this->conn->begin_transaction();
        
        try {
            // Update deposit
            $stmt = $this->conn->prepare("
                UPDATE deposits 
                SET cash_status = 'rejected',
                    cash_approved_by = ?,
                    cash_approved_at = NOW()
                WHERE id = ? AND cash_status = 'pending'
            ");
            $stmt->bind_param("ii", $chief_id, $deposit_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update deposit");
            }
            
            // Update cash approval
            $stmt = $this->conn->prepare("
                UPDATE cash_approvals 
                SET status = 'rejected',
                    approved_at = NOW(),
                    notes = ?
                WHERE deposit_id = ?
            ");
            $stmt->bind_param("si", $notes, $deposit_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update cash approval");
            }
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Cash rejection failed: " . $e->getMessage());
            return false;
        }
    }
    
    public function getPendingCashApprovals($chief_id) {
        $stmt = $this->conn->prepare("
            SELECT d.*, u.first_name, u.last_name, u.email, u.phone, t.name as team_name
            FROM deposits d
            JOIN users u ON d.user_id = u.id
            JOIN teams t ON d.team_id = t.id
            WHERE d.cash_status = 'pending' 
            AND d.payment_method_id = 7
            AND t.chief_id = ?
            ORDER BY d.deposit_date DESC
        ");
        $stmt->bind_param("i", $chief_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function processMobileMoneyPayment($phone, $amount, $network) {
        // In a real system, this would integrate with MTN/Airtel APIs
        // For simulation, we'll create a mock transaction
        
        $transaction_id = 'MM_' . strtoupper($network) . '_' . time() . '_' . rand(1000, 9999);
        
        // Simulate API call delay
        sleep(2);
        
        // Simulate payment processing (90% success rate)
        $success = (rand(1, 100) <= 90);
        
        if ($success) {
            return [
                'success' => true,
                'transaction_id' => $transaction_id,
                'message' => 'Payment processed successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Payment failed. Please try again.'
            ];
        }
    }
    
    public function processCardPayment($card_number, $expiry, $cvv, $amount, $name) {
        // In a real system, this would integrate with payment gateway like Stripe
        // For simulation, we'll create a mock transaction
        
        $transaction_id = 'CARD_' . time() . '_' . rand(1000, 9999);
        
        // Validate card
        if (!$this->validateCreditCard($card_number)) {
            return [
                'success' => false,
                'message' => 'Invalid card number'
            ];
        }
        
        // Simulate API call delay
        sleep(3);
        
        // Simulate payment processing (85% success rate)
        $success = (rand(1, 100) <= 85);
        
        if ($success) {
            return [
                'success' => true,
                'transaction_id' => $transaction_id,
                'last_four' => substr($card_number, -4),
                'network' => $this->getCardNetwork($card_number),
                'message' => 'Payment authorized'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Payment declined by bank'
            ];
        }
    }
    
    // Get user by ID
    public function getUser($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
?>