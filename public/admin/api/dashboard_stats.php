<?php
require_once '../../../includes/functions.php';
require_admin();

header('Content-Type: application/json');

try {
    // Get total users
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $stmt->execute();
    $totalUsers = $stmt->fetchColumn();
    
    // Get active users (logged in within last 30 days)
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) FROM progress_logs WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $stmt->execute();
    $activeUsers = $stmt->fetchColumn();
    
    // Get total workout plans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM workout_plans");
    $stmt->execute();
    $totalWorkouts = $stmt->fetchColumn();
    
    // Get active challenges
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM challenges WHERE is_active = 1");
    $stmt->execute();
    $activeChallenges = $stmt->fetchColumn();
    
    // Get total challenge participants
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM challenge_participants");
    $stmt->execute();
    $totalParticipants = $stmt->fetchColumn();
    
    // Get recent progress logs
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM progress_logs 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute();
    $recentProgress = $stmt->fetchColumn();
    
    // Get new users this month
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM users 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND role = 'user'
    ");
    $stmt->execute();
    $newUsers = $stmt->fetchColumn();
    
    // Get top performing users (most progress logs)
    $stmt = $pdo->prepare("
        SELECT u.name, COUNT(pl.id) as progress_count
        FROM users u
        LEFT JOIN progress_logs pl ON u.id = pl.user_id
        WHERE u.role = 'user'
        GROUP BY u.id
        ORDER BY progress_count DESC
        LIMIT 5
    ");
    $stmt->execute();
    $topUsers = $stmt->fetchAll();
    
    // Get challenge participation stats
    $stmt = $pdo->prepare("
        SELECT c.title, COUNT(cp.user_id) as participant_count
        FROM challenges c
        LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
        WHERE c.is_active = 1
        GROUP BY c.id
        ORDER BY participant_count DESC
        LIMIT 5
    ");
    $stmt->execute();
    $popularChallenges = $stmt->fetchAll();
    
    // Get recent activity
    $stmt = $pdo->prepare("
        SELECT 
            'user_registered' as type,
            u.name as user_name,
            u.created_at as time,
            CONCAT(u.name, ' joined the platform') as message
        FROM users u
        WHERE u.role = 'user' AND u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        UNION ALL
        
        SELECT 
            'challenge_created' as type,
            u.name as user_name,
            c.created_at as time,
            CONCAT('New challenge: ', c.title) as message
        FROM challenges c
        JOIN users u ON c.created_by = u.id
        WHERE c.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        UNION ALL
        
        SELECT 
            'workout_created' as type,
            u.name as user_name,
            wp.created_at as time,
            CONCAT('New workout: ', wp.name) as message
        FROM workout_plans wp
        JOIN users u ON wp.user_id = u.id
        WHERE wp.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        ORDER BY time DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentActivity = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'totalUsers' => (int)$totalUsers,
            'activeUsers' => (int)$activeUsers,
            'totalWorkouts' => (int)$totalWorkouts,
            'activeChallenges' => (int)$activeChallenges,
            'totalParticipants' => (int)$totalParticipants,
            'recentProgress' => (int)$recentProgress,
            'newUsers' => (int)$newUsers
        ],
        'topUsers' => $topUsers,
        'popularChallenges' => $popularChallenges,
        'recentActivity' => $recentActivity
    ]);
    
} catch (Exception $e) {
    log_error('Dashboard stats failed', ['error' => $e->getMessage()]);
    echo json_encode(['error' => 'Failed to load dashboard statistics']);
}
