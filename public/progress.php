<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

$error = '';
$success = '';

// Fetch data for selects
$workout_plans = get_user_workout_plans($user_id);
$stmt = $pdo->prepare("SELECT id, name FROM exercises ORDER BY name");
$stmt->execute();
$exercises = $stmt->fetchAll();

// Handle new progress log
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_progress'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$date = trim($_POST['date'] ?? date('Y-m-d'));
		$workout_plan_id = $_POST['workout_plan_id'] !== '' ? (int)$_POST['workout_plan_id'] : null;
		$exercise_id = $_POST['exercise_id'] !== '' ? (int)$_POST['exercise_id'] : null;
		$sets = (int)($_POST['sets'] ?? 0);
		$reps = (int)($_POST['reps'] ?? 0);
		$weight = $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;
		$duration_minutes = $_POST['duration_minutes'] !== '' ? (int)$_POST['duration_minutes'] : null;
		$notes = trim($_POST['notes'] ?? '');

		if ($sets <= 0 || $reps <= 0) {
			$error = 'Sets and reps must be greater than 0.';
		} else {
			try {
				log_progress($user_id, $workout_plan_id, $exercise_id, $date, $sets, $reps, $weight, $duration_minutes, $notes);
				$success = 'Progress logged successfully.';
			} catch (Exception $e) {
				log_error('Log progress failed', ['error' => $e->getMessage()]);
				$error = 'Failed to save progress.';
			}
		}
	}
}

$recent_progress = get_user_progress($user_id, 25);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Progress - GymFit Hub</title>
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
					<li class="nav-item"><a class="nav-link active" href="progress.php">Progress</a></li>
					<li class="nav-item"><a class="nav-link" href="measurements.php">Measurements</a></li>
					<li class="nav-item"><a class="nav-link" href="community.php">Community</a></li>
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<h2 class="mb-4"><i class="fas fa-chart-line me-2"></i>Log Progress</h2>

		<?php if ($error): ?>
			<div class="alert alert-danger"><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success"><?= h($success) ?></div>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-lg-5">
				<div class="card">
					<div class="card-header">New Log</div>
					<div class="card-body">
						<form method="POST">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="mb-3">
								<label class="form-label">Date</label>
								<input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
							</div>
							<div class="mb-3">
								<label class="form-label">Workout (optional)</label>
								<select name="workout_plan_id" class="form-select">
									<option value="">Select workout (optional)</option>
									<?php foreach ($workout_plans as $wp): ?>
										<option value="<?= (int)$wp['id'] ?>"><?= h($wp['name']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="mb-3">
								<label class="form-label">Exercise (optional)</label>
								<select name="exercise_id" class="form-select">
									<option value="">Select exercise (optional)</option>
									<?php foreach ($exercises as $ex): ?>
										<option value="<?= (int)$ex['id'] ?>"><?= h($ex['name']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Sets</label>
									<input type="number" name="sets" class="form-control" min="1" value="3" required>
								</div>
								<div class="col-md-6 mb-3">
									<label class="form-label">Reps</label>
									<input type="number" name="reps" class="form-control" min="1" value="10" required>
								</div>
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Weight (kg)</label>
									<input type="number" step="0.1" name="weight" class="form-control">
								</div>
								<div class="col-md-6 mb-3">
									<label class="form-label">Duration (min)</label>
									<input type="number" name="duration_minutes" class="form-control">
								</div>
							</div>
							<div class="mb-3">
								<label class="form-label">Notes</label>
								<textarea name="notes" class="form-control" rows="3"></textarea>
							</div>
							<button type="submit" name="log_progress" class="btn btn-primary w-100">
								<i class="fas fa-save me-1"></i>Save Log
							</button>
						</form>
					</div>
				</div>
			</div>
			<div class="col-lg-7">
				<div class="card">
					<div class="card-header">Recent Logs</div>
					<div class="card-body">
						<?php if (empty($recent_progress)): ?>
							<p class="text-muted mb-0">No progress logs yet.</p>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-hover">
									<thead>
										<tr>
											<th>Date</th>
											<th>Workout</th>
											<th>Exercise</th>
											<th>Sets/Reps</th>
											<th>Weight</th>
											<th>Duration</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($recent_progress as $p): ?>
											<tr>
												<td><?= format_date($p['date']) ?></td>
												<td><?= h($p['workout_name'] ?: 'Custom') ?></td>
												<td><?= h($p['exercise_name'] ?: 'General') ?></td>
												<td><?= (int)$p['sets'] ?>x<?= (int)$p['reps'] ?></td>
												<td><?= $p['weight'] ? $p['weight'] . ' kg' : '-' ?></td>
												<td><?= $p['duration_minutes'] ? $p['duration_minutes'] . ' min' : '-' ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
