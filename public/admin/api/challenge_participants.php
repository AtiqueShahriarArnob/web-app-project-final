<?php
require_once '../../../includes/functions.php';
require_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$action = $_POST['action'] ?? '';
$challenge_id = (int)($_POST['challenge_id'] ?? 0);
$user_id = (int)($_POST['user_id'] ?? 0);

if (!$challenge_id || !$user_id) {
    echo json_encode(['error' => 'Invalid challenge or user ID']);
    exit;
}

try {
    switch ($action) {
        case 'add_participant':
            // Check if user is already participating
            $stmt = $pdo->prepare("SELECT id FROM challenge_participants WHERE challenge_id = ? AND user_id = ?");
            $stmt->execute([$challenge_id, $user_id]);
            
            if ($stmt->fetch()) {
                echo json_encode(['error' => 'User is already participating in this challenge']);
                exit;
            }
            
            // Add participant
            $stmt = $pdo->prepare("INSERT INTO challenge_participants (challenge_id, user_id) VALUES (?, ?)");
            $stmt->execute([$challenge_id, $user_id]);
            
            // Create notification
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, related_id) VALUES (?, ?, ?, 'challenge_invite', ?)");
            $stmt->execute([
                $user_id,
                'Challenge Invitation',
                'You have been added to a new fitness challenge!',
                $challenge_id
            ]);
            
            echo json_encode(['success' => true, 'message' => 'User added to challenge']);
            break;
            
        case 'remove_participant':
            // Remove participant
            $stmt = $pdo->prepare("DELETE FROM challenge_participants WHERE challenge_id = ? AND user_id = ?");
            $stmt->execute([$challenge_id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'User removed from challenge']);
            break;
            
        case 'get_participants':
            // Get all participants for a challenge
            $stmt = $pdo->prepare("
                SELECT cp.*, u.name, u.email, u.profile_picture
                FROM challenge_participants cp
                JOIN users u ON u.id = cp.user_id
                WHERE cp.challenge_id = ?
                ORDER BY cp.joined_at DESC
            ");
            $stmt->execute([$challenge_id]);
            $participants = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'participants' => $participants]);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    log_error('Challenge participant management failed', ['error' => $e->getMessage()]);
    echo json_encode(['error' => 'Operation failed']);
}
