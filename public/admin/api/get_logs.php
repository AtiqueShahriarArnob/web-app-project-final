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

$type = $_POST['type'] ?? 'error';
$limit = 100; // Limit log entries

try {
    switch ($type) {
        case 'error':
            $stmt = $pdo->prepare("
                SELECT log_level, category, message, ip_address, created_at 
                FROM system_logs 
                WHERE log_level IN ('error', 'critical') 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            break;
            
        case 'access':
            $stmt = $pdo->prepare("
                SELECT log_level, category, message, ip_address, created_at 
                FROM system_logs 
                WHERE category = 'security' 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            break;
            
        case 'security':
            $stmt = $pdo->prepare("
                SELECT admin_id, action, entity_type, ip_address, created_at 
                FROM admin_audit_log 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            break;
            
        default:
            $stmt = $pdo->prepare("
                SELECT log_level, category, message, ip_address, created_at 
                FROM system_logs 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
    }
    
    $stmt->execute([$limit]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format logs for display
    $formatted_logs = '';
    foreach ($logs as $log) {
        $timestamp = date('Y-m-d H:i:s', strtotime($log['created_at']));
        
        if ($type === 'security') {
            $formatted_logs .= "[{$timestamp}] {$log['action']} on {$log['entity_type']} from {$log['ip_address']}\n";
        } else {
            $level = strtoupper($log['log_level']);
            $category = $log['category'];
            $message = $log['message'];
            $ip = $log['ip_address'];
            $formatted_logs .= "[{$timestamp}] [{$level}] [{$category}] {$message} (IP: {$ip})\n";
        }
    }
    
    if (empty($formatted_logs)) {
        $formatted_logs = "No logs found for type: {$type}";
    }
    
    echo json_encode(['success' => true, 'logs' => $formatted_logs]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
