<?php
require_once '../../../includes/functions.php';
require_admin();
header('Content-Type: application/json');

try {
	$recent = [];

	// New users
	$stmt = $pdo->prepare("SELECT 'user' AS type, id, name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5");
	$stmt->execute();
	$recentUsers = $stmt->fetchAll();
	foreach ($recentUsers as $u) {
		$recent[] = [
			'type' => 'user',
			'message' => 'New user: ' . $u['name'] . ' (' . $u['email'] . ')',
			'time' => $u['created_at']
		];
	}

	// Completed challenges
	$stmt = $pdo->prepare("SELECT cp.user_id, u.name, c.title, cp.updated_at
		FROM challenge_participants cp
		JOIN users u ON u.id = cp.user_id
		JOIN challenges c ON c.id = cp.challenge_id
		WHERE cp.completed = 1
		ORDER BY cp.updated_at DESC LIMIT 5");
	$stmt->execute();
	$completed = $stmt->fetchAll();
	foreach ($completed as $row) {
		$recent[] = [
			'type' => 'challenge',
			'message' => $row['name'] . ' completed challenge: ' . $row['title'],
			'time' => $row['updated_at']
		];
	}

	// Recent measurements
	$stmt = $pdo->prepare("SELECT bm.user_id, u.name, bm.date, bm.created_at
		FROM body_measurements bm
		JOIN users u ON u.id = bm.user_id
		ORDER BY bm.created_at DESC LIMIT 5");
	$stmt->execute();
	$measures = $stmt->fetchAll();
	foreach ($measures as $m) {
		$recent[] = [
			'type' => 'measurement',
			'message' => $m['name'] . ' logged measurements on ' . $m['date'],
			'time' => $m['created_at']
		];
	}

	// Sort by time desc
	usort($recent, function($a, $b) {
		return strtotime($b['time']) <=> strtotime($a['time']);
	});

	echo json_encode(['items' => array_slice($recent, 0, 10)]);
} catch (Exception $e) {
	log_error('Admin recent activity failed', ['error' => $e->getMessage()]);
	http_response_code(500);
	echo json_encode(['error' => 'Failed to load recent activity']);
}
