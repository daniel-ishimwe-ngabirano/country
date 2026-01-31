<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

$auth = new Auth();
$functions = new CooperativeFunctions();

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'chief') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $team_id = $_POST['team_id'] ?? null;
    $email = $_POST['email'] ?? null;
    
    if (!$team_id || !$email) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }
    
    // Check if team belongs to current user
    $team = $functions->getTeam($team_id);
    if ($team['chief_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access to team']);
        exit();
    }
    
    // Check if user exists
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) {
        // Send email invitation
        if ($functions->sendInvitation($team_id, $email, $_SESSION['user_id'])) {
            echo json_encode(['success' => true, 'message' => 'Invitation email sent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send invitation']);
        }
        exit();
    }
    
    // Check if already in team
    $stmt = $conn->prepare("SELECT * FROM team_members WHERE team_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $team_id, $user['id']);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'User is already a team member']);
        exit();
    }
    
    // // Add to team directly
    if ($functions->addTeamMember($team_id, $user['id'])) {
        echo json_encode(['success' => true, 'message' => 'User added to team successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add user to team']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>