<?php
require_once '../../includes/functions.php';

// Set JSON content type
header('Content-Type: application/json');

// Require login
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $count = get_unread_notification_count($user_id);
    echo json_encode(['count' => $count]);
} catch (Exception $e) {
    log_error('Failed to get notification count', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
?>
