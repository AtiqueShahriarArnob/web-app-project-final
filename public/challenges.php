<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_challenge'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$challenge_id = (int)$_POST['challenge_id'];
		try {
			join_challenge($challenge_id, $user_id);
			$success = 'You joined the challenge!';
		} catch (Exception $e) {
			log_error('Join challenge failed', ['error' => $e->getMessage()]);
			$error = 'Failed to join challenge.';
		}
	}
}

$active_challenges = get_active_challenges();
$user_challenges = get_user_challenges($user_id);
$joined_ids = array_column($user_challenges, 'id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Challenges - GymFit Hub</title>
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
					<li class="nav-item"><a class="nav-link active" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<h2 class="mb-4"><i class="fas fa-trophy me-2"></i>Challenges</h2>

		<?php if ($error): ?>
			<div class="alert alert-danger"><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success"><?= h($success) ?></div>
		<?php endif; ?>

		<div class="row g-4">
			<?php if (empty($active_challenges)): ?>
				<div class="col-12"><p class="text-muted">No active challenges.</p></div>
			<?php else: ?>
				<?php foreach ($active_challenges as $c): ?>
					<div class="col-md-6">
						<div class="card h-100">
							<div class="card-body">
								<h5 class="card-title mb-1"><a class="text-decoration-none" href="challenge_view.php?id=<?= (int)$c['id'] ?>"><?= h($c['title']) ?></a></h5>
								<p class="text-muted small mb-2">By <?= h($c['creator_name']) ?> • <?= (int)$c['participant_count'] ?> participants</p>
								<p><?= h($c['description']) ?></p>
								<p class="mb-2"><strong>Duration:</strong> <?= (int)$c['duration_days'] ?> days</p>
								<p class="mb-3"><strong>Target:</strong> <?= h($c['target_value']) . ' ' . h($c['target_unit']) ?></p>
								<?php $already = in_array($c['id'], $joined_ids); ?>
								<form method="POST">
									<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
									<input type="hidden" name="challenge_id" value="<?= (int)$c['id'] ?>">
									<button class="btn btn-primary" type="submit" name="join_challenge" <?= $already ? 'disabled' : '' ?>>
										<i class="fas fa-flag-checkered me-1"></i><?= $already ? 'Joined' : 'Join Challenge' ?>
									</button>
								</form>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
