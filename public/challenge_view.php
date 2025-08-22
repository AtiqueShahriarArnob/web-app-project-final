<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];
$challenge_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($challenge_id <= 0) {
	header('Location: challenges.php');
	exit;
}

$error = '';
$success = '';

// Join challenge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_challenge'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		try {
			join_challenge($challenge_id, $user_id);
			$success = 'You joined the challenge!';
		} catch (Exception $e) {
			log_error('Join challenge failed', ['error' => $e->getMessage()]);
			$error = 'Failed to join challenge.';
		}
	}
}

// Add progress
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_progress'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$amount = (float)($_POST['amount'] ?? 0);
		if ($amount <= 0) {
			$error = 'Please enter a positive progress amount.';
		} else {
			if (add_challenge_progress($challenge_id, $user_id, $amount)) {
				$success = 'Progress logged.';
			} else {
				$error = 'Failed to log progress.';
			}
		}
	}
}

// Load challenge details
$stmt = $pdo->prepare("SELECT c.*, u.name AS creator_name, COUNT(cp.user_id) AS participant_count
	FROM challenges c
	LEFT JOIN users u ON u.id = c.created_by
	LEFT JOIN challenge_participants cp ON cp.challenge_id = c.id
	WHERE c.id = ?
	GROUP BY c.id");
$stmt->execute([$challenge_id]);
$challenge = $stmt->fetch();

// Check whether current user already joined and current progress
$participant = get_challenge_participant($challenge_id, $user_id);
$already_joined = !!$participant;
$current_progress = $participant ? (float)$participant['current_progress'] : 0;
$completed = $participant ? (int)$participant['completed'] : 0;

// Leaderboard
$leaderboard = get_challenge_leaderboard($challenge_id, 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Challenge - GymFit Hub</title>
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
					<li class="nav-item"><a class="nav-link active" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<a href="challenges.php" class="btn btn-sm btn-secondary mb-3"><i class="fas fa-arrow-left me-1"></i>Back</a>

		<?php if ($error): ?>
			<div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success" role="alert"><i class="fas fa-check-circle me-2"></i><?= h($success) ?></div>
		<?php endif; ?>

		<?php if (!$challenge): ?>
			<div class="alert alert-warning">Challenge not found.</div>
		<?php else: ?>
			<div class="row g-4">
				<div class="col-lg-8">
					<div class="card mb-4">
						<div class="card-body">
							<h2 class="mb-1"><?= h($challenge['title']) ?></h2>
							<p class="text-muted mb-3">By <?= h($challenge['creator_name'] ?: 'Admin User') ?> • <?= (int)$challenge['participant_count'] ?> participants</p>
							<p><?= nl2br(h($challenge['description'])) ?></p>

							<div class="row g-3 mb-3">
								<div class="col-md-3">
									<div class="border rounded p-3 bg-light">
										<small class="text-muted">Duration</small>
										<div><strong><?= (int)$challenge['duration_days'] ?> days</strong></div>
									</div>
								</div>
								<div class="col-md-3">
									<div class="border rounded p-3 bg-light">
										<small class="text-muted">Target</small>
										<div><strong><?= h(number_format((float)$challenge['target_value'], 2)) . ' ' . h($challenge['target_unit']) ?></strong></div>
									</div>
								</div>
								<div class="col-md-6">
									<div class="border rounded p-3 bg-light">
										<small class="text-muted">Dates</small>
										<div><strong><?= format_date($challenge['start_date']) ?> - <?= format_date($challenge['end_date']) ?></strong></div>
									</div>
								</div>
							</div>

							<div class="d-flex gap-2">
								<form method="POST">
									<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
									<button class="btn btn-primary" type="submit" name="join_challenge" <?= $already_joined ? 'disabled' : '' ?>>
										<i class="fas fa-flag-checkered me-1"></i><?= $already_joined ? 'Joined' : 'Join Challenge' ?>
									</button>
								</form>
								<?php if ($already_joined): ?>
									<form method="POST" class="d-flex align-items-center">
										<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
										<div class="input-group">
											<input type="number" step="0.1" min="0.1" class="form-control" name="amount" placeholder="Add progress (<?= h($challenge['target_unit']) ?>)">
											<button class="btn btn-outline-primary" type="submit" name="add_progress"><i class="fas fa-plus"></i></button>
										</div>
									</form>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="card">
						<div class="card-header">Leaderboard</div>
						<div class="card-body">
							<?php if (empty($leaderboard)): ?>
								<p class="text-muted mb-0">No participants yet.</p>
							<?php else: ?>
								<div class="table-responsive">
									<table class="table table-hover align-middle">
										<thead>
											<tr>
												<th>#</th>
												<th>User</th>
												<th>Progress</th>
												<th>Status</th>
											</tr>
										</thead>
										<tbody>
											<?php $i=1; foreach ($leaderboard as $row): ?>
												<tr>
													<td><?= $i++ ?></td>
													<td class="d-flex align-items-center gap-2">
														<img src="<?= $row['profile_picture'] ?: 'https://via.placeholder.com/32' ?>" class="rounded-circle" width="32" height="32" alt="">
														<span><?= h($row['name']) ?></span>
													</td>
													<td><?= h(number_format((float)$row['current_progress'], 2)) . ' ' . h($challenge['target_unit']) ?></td>
													<td><?= $row['completed'] ? '<span class="badge bg-success">Completed</span>' : '<span class="badge bg-secondary">In Progress</span>' ?></td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<div class="col-lg-4">
					<div class="card">
						<div class="card-header">Your Progress</div>
						<div class="card-body">
							<?php if (!$already_joined): ?>
								<p class="text-muted mb-0">Join the challenge to track your progress.</p>
							<?php else: ?>
								<p class="mb-1"><strong>Current:</strong> <?= h(number_format($current_progress, 2)) . ' ' . h($challenge['target_unit']) ?></p>
								<p class="mb-3"><strong>Target:</strong> <?= h(number_format((float)$challenge['target_value'], 2)) . ' ' . h($challenge['target_unit']) ?></p>
								<div class="progress" style="height: 12px;">
									<?php $pct = (float)$challenge['target_value'] > 0 ? min(100, ($current_progress / (float)$challenge['target_value']) * 100) : 0; ?>
									<div class="progress-bar" style="width: <?= $pct ?>%"></div>
								</div>
								<?php if ($completed): ?>
									<div class="alert alert-success mt-3"><i class="fas fa-trophy me-2"></i>Congratulations! You completed this challenge.</div>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
