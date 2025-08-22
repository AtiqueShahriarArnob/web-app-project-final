<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];

if (isset($_GET['mark'])) {
	$nid = (int)$_GET['mark'];
	mark_notification_read($nid, $user_id);
	header('Location: notifications.php');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
	$all = get_user_notifications($user_id, 100);
	foreach ($all as $n) {
		mark_notification_read($n['id'], $user_id);
	}
	header('Location: notifications.php');
	exit;
}

$notifications = get_user_notifications($user_id, 50);
$unread_count = get_unread_notification_count($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Notifications - GymFit Hub</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container">
			<a class="navbar-brand" href="dashboard.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub</a>
			<div class="collapse navbar-collapse">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
					<li class="nav-item"><a class="nav-link" href="workouts.php">Workouts</a></li>
					<li class="nav-item"><a class="nav-link" href="community.php">Community</a></li>
					<li class="nav-item"><a class="nav-link" href="measurements.php">Measurements</a></li>
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link active" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h2 class="mb-0"><i class="fas fa-bell me-2"></i>Notifications</h2>
			<form method="POST">
				<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
				<button class="btn btn-sm btn-outline-primary" name="mark_all" type="submit" <?= $unread_count ? '' : 'disabled' ?>>Mark all read</button>
			</form>
		</div>

		<?php if (empty($notifications)): ?>
			<p class="text-muted">No notifications yet.</p>
		<?php else: ?>
			<div class="list-group">
				<?php foreach ($notifications as $n): ?>
					<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-start <?= $n['is_read'] ? '' : 'list-group-item-warning' ?>" href="<?= $n['is_read'] ? '#' : ('notifications.php?mark=' . (int)$n['id']) ?>">
						<div class="ms-2 me-auto">
							<div class="fw-bold"><i class="fas fa-<?= $n['type'] === 'workout_reminder' ? 'dumbbell' : ($n['type'] === 'challenge_invite' ? 'trophy' : 'info-circle') ?> me-2"></i><?= h($n['title']) ?></div>
							<div class="small text-muted"><?= h($n['message']) ?></div>
						</div>
						<small class="text-muted"><?= format_datetime($n['created_at']) ?></small>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
