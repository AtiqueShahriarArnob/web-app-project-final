<?php
require_once '../../../includes/functions.php';
require_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

try {
    // Clear all user sessions
    $stmt = $pdo->prepare("UPDATE user_sessions SET is_active = 0 WHERE is_active = 1");
    $stmt->execute();
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO admin_audit_log (admin_id, action, entity_type, ip_address, user_agent) 
        VALUES (?, 'clear_sessions', 'system', ?, ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
    
    echo json_encode(['success' => true, 'message' => 'All user sessions cleared successfully']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
