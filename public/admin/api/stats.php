<?php
require_once '../../../includes/functions.php';
require_admin();
header('Content-Type: application/json');

try {
	// Total users
	$stmt = $pdo->prepare('SELECT COUNT(*) FROM users');
	$stmt->execute();
	$totalUsers = (int)$stmt->fetchColumn();

	// Active challenges (ongoing)
	$stmt = $pdo->prepare('SELECT COUNT(*) FROM challenges WHERE is_active = 1 AND end_date >= CURDATE()');
	$stmt->execute();
	$activeChallenges = (int)$stmt->fetchColumn();

	// Total workout plans
	$stmt = $pdo->prepare('SELECT COUNT(*) FROM workout_plans');
	$stmt->execute();
	$totalPlans = (int)$stmt->fetchColumn();

	// Average progress across challenge participants
	$stmt = $pdo->prepare('SELECT AVG(CASE WHEN c.target_value > 0 THEN (cp.current_progress / c.target_value) * 100 ELSE NULL END)
		FROM challenge_participants cp JOIN challenges c ON c.id = cp.challenge_id');
	$stmt->execute();
	$avgProgress = (float)$stmt->fetchColumn();
	$avgProgress = $avgProgress ? round($avgProgress, 1) : 0.0;

	echo json_encode([
		'totalUsers' => $totalUsers,
		'activeChallenges' => $activeChallenges,
		'totalPlans' => $totalPlans,
		'avgProgressPct' => $avgProgress
	]);
} catch (Exception $e) {
	log_error('Admin stats failed', ['error' => $e->getMessage()]);
	http_response_code(500);
	echo json_encode(['error' => 'Failed to load stats']);
}
