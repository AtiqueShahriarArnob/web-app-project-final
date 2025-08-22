<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];
$plan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($plan_id <= 0) {
	header('Location: workouts.php');
	exit;
}

// Load plan and ensure ownership
$stmt = $pdo->prepare("SELECT * FROM workout_plans WHERE id = ? AND user_id = ?");
$stmt->execute([$plan_id, $user_id]);
$plan = $stmt->fetch();
if (!$plan) {
	// Not found or not owned
	header('Location: workouts.php');
	exit;
}

$error = '';
$success = '';

// Handle plan update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_plan'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$name = trim($_POST['name'] ?? '');
		$description = trim($_POST['description'] ?? '');
		$difficulty = $_POST['difficulty'] ?? 'beginner';
		$is_public = isset($_POST['is_public']) ? 1 : 0;

		if ($name === '') {
			$error = 'Workout name is required.';
		} elseif (!in_array($difficulty, ['beginner','intermediate','advanced'], true)) {
			$error = 'Invalid difficulty.';
		} else {
			try {
				$stmt = $pdo->prepare("UPDATE workout_plans SET name = ?, description = ?, difficulty = ?, is_public = ? WHERE id = ? AND user_id = ?");
				$stmt->execute([$name, $description, $difficulty, $is_public, $plan_id, $user_id]);
				$success = 'Workout plan updated.';
				// refresh plan
				$stmt = $pdo->prepare("SELECT * FROM workout_plans WHERE id = ? AND user_id = ?");
				$stmt->execute([$plan_id, $user_id]);
				$plan = $stmt->fetch();
			} catch (Exception $e) {
				log_error('Update workout plan failed', ['error' => $e->getMessage()]);
				$error = 'Failed to update workout plan.';
			}
		}
	}
}

// Handle adding exercise to plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_exercise'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$exercise_id = isset($_POST['exercise_id']) && $_POST['exercise_id'] !== '' ? (int)$_POST['exercise_id'] : null;
		$sets = (int)($_POST['sets'] ?? 0);
		$reps = (int)($_POST['reps'] ?? 0);
		$weight = isset($_POST['weight']) && $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;
		$duration_minutes = isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '' ? (int)$_POST['duration_minutes'] : null;
		$rest_seconds = isset($_POST['rest_seconds']) && $_POST['rest_seconds'] !== '' ? (int)$_POST['rest_seconds'] : null;
		$order_index = isset($_POST['order_index']) && $_POST['order_index'] !== '' ? (int)$_POST['order_index'] : 0;

		if (!$exercise_id || $sets <= 0 || $reps <= 0) {
			$error = 'Exercise, sets and reps are required.';
		} else {
			try {
				$stmt = $pdo->prepare("INSERT INTO workout_exercises (workout_plan_id, exercise_id, sets, reps, weight, duration_minutes, rest_seconds, order_index) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
				$stmt->execute([$plan_id, $exercise_id, $sets, $reps, $weight, $duration_minutes, $rest_seconds, $order_index]);
				$success = 'Exercise added to plan.';
			} catch (Exception $e) {
				log_error('Add exercise to plan failed', ['error' => $e->getMessage()]);
				$error = 'Failed to add exercise.';
			}
		}
	}
}

// Handle deleting a workout exercise row
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_workout_exercise'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$we_id = (int)($_POST['workout_exercise_id'] ?? 0);
		try {
			$stmt = $pdo->prepare("DELETE we FROM workout_exercises we INNER JOIN workout_plans wp ON wp.id = we.workout_plan_id AND wp.user_id = ? WHERE we.id = ?");
			$stmt->execute([$user_id, $we_id]);
			$success = 'Exercise removed from plan.';
		} catch (Exception $e) {
			log_error('Delete workout exercise failed', ['error' => $e->getMessage()]);
			$error = 'Failed to remove exercise.';
		}
	}
}

// Load exercises for this plan
$stmt = $pdo->prepare("SELECT we.*, e.name AS exercise_name FROM workout_exercises we LEFT JOIN exercises e ON e.id = we.exercise_id WHERE we.workout_plan_id = ? ORDER BY we.order_index ASC, we.id ASC");
$stmt->execute([$plan_id]);
$plan_exercises = $stmt->fetchAll();

// Load available exercises
$stmt = $pdo->prepare("SELECT id, name FROM exercises ORDER BY name");
$stmt->execute();
$exercises = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Edit Workout - GymFit Hub</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<style>
		.card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 10px; }
	</style>
</head>
<body class="bg-light">
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container">
			<a class="navbar-brand" href="workouts.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub</a>
			<div class="collapse navbar-collapse">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
					<li class="nav-item"><a class="nav-link active" href="workouts.php">Workouts</a></li>
					<li class="nav-item"><a class="nav-link" href="community.php">Community</a></li>
					<li class="nav-item"><a class="nav-link" href="measurements.php">Measurements</a></li>
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h2 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Workout</h2>
			<a class="btn btn-secondary" href="workouts.php">Back</a>
		</div>

		<?php if ($error): ?>
			<div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success" role="alert"><i class="fas fa-check-circle me-2"></i><?= h($success) ?></div>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-lg-5">
				<div class="card">
					<div class="card-header">Workout Details</div>
					<div class="card-body">
						<form method="POST">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="mb-3">
								<label class="form-label">Name</label>
								<input type="text" class="form-control" name="name" value="<?= h($plan['name']) ?>" required>
							</div>
							<div class="mb-3">
								<label class="form-label">Description</label>
								<textarea class="form-control" name="description" rows="4"><?= h($plan['description']) ?></textarea>
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Difficulty</label>
									<select class="form-select" name="difficulty">
										<option value="beginner" <?= $plan['difficulty']==='beginner'?'selected':'' ?>>Beginner</option>
										<option value="intermediate" <?= $plan['difficulty']==='intermediate'?'selected':'' ?>>Intermediate</option>
										<option value="advanced" <?= $plan['difficulty']==='advanced'?'selected':'' ?>>Advanced</option>
									</select>
								</div>
								<div class="col-md-6 mb-3 d-flex align-items-end">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" id="is_public" name="is_public" <?= $plan['is_public'] ? 'checked' : '' ?>>
										<label class="form-check-label" for="is_public">Public</label>
									</div>
								</div>
							</div>
							<button class="btn btn-primary" type="submit" name="save_plan"><i class="fas fa-save me-1"></i>Save</button>
						</form>
					</div>
				</div>
			</div>

			<div class="col-lg-7">
				<div class="card mb-4">
					<div class="card-header">Add Exercise</div>
					<div class="card-body">
						<form method="POST" class="row g-3">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="col-md-6">
								<label class="form-label">Exercise</label>
								<select name="exercise_id" class="form-select" required>
									<option value="">Select exercise</option>
									<?php foreach ($exercises as $ex): ?>
										<option value="<?= (int)$ex['id'] ?>"><?= h($ex['name']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-md-2">
								<label class="form-label">Sets</label>
								<input type="number" class="form-control" name="sets" value="3" min="1" required>
							</div>
							<div class="col-md-2">
								<label class="form-label">Reps</label>
								<input type="number" class="form-control" name="reps" value="10" min="1" required>
							</div>
							<div class="col-md-2">
								<label class="form-label">Order</label>
								<input type="number" class="form-control" name="order_index" value="<?= count($plan_exercises) + 1 ?>" min="0">
							</div>
							<div class="col-md-3">
								<label class="form-label">Weight (kg)</label>
								<input type="number" step="0.1" class="form-control" name="weight">
							</div>
							<div class="col-md-3">
								<label class="form-label">Duration (min)</label>
								<input type="number" class="form-control" name="duration_minutes">
							</div>
							<div class="col-md-3">
								<label class="form-label">Rest (sec)</label>
								<input type="number" class="form-control" name="rest_seconds">
							</div>
							<div class="col-md-3 d-flex align-items-end">
								<button class="btn btn-outline-primary w-100" type="submit" name="add_exercise"><i class="fas fa-plus me-1"></i>Add</button>
							</div>
						</form>
					</div>
				</div>

				<div class="card">
					<div class="card-header">Exercises in Plan</div>
					<div class="card-body">
						<?php if (empty($plan_exercises)): ?>
							<p class="text-muted mb-0">No exercises yet.</p>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-hover align-middle">
									<thead>
										<tr>
											<th>#</th>
											<th>Exercise</th>
											<th>Sets</th>
											<th>Reps</th>
											<th>Weight</th>
											<th>Duration</th>
											<th>Rest</th>
											<th>Order</th>
											<th></th>
										</tr>
									</thead>
									<tbody>
										<?php $i=1; foreach ($plan_exercises as $we): ?>
											<tr>
												<td><?= $i++ ?></td>
												<td><?= h($we['exercise_name'] ?: 'General') ?></td>
												<td><?= (int)$we['sets'] ?></td>
												<td><?= (int)$we['reps'] ?></td>
												<td><?= $we['weight'] ? $we['weight'] . ' kg' : '-' ?></td>
												<td><?= $we['duration_minutes'] ? $we['duration_minutes'] . ' min' : '-' ?></td>
												<td><?= $we['rest_seconds'] ? $we['rest_seconds'] . ' s' : '-' ?></td>
												<td><?= (int)$we['order_index'] ?></td>
												<td>
													<form method="POST" onsubmit="return confirm('Remove this exercise from the plan?');" style="display:inline;">
														<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
														<input type="hidden" name="workout_exercise_id" value="<?= (int)$we['id'] ?>">
														<button class="btn btn-sm btn-outline-danger" name="delete_workout_exercise" type="submit"><i class="fas fa-trash"></i></button>
													</form>
												</td>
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
