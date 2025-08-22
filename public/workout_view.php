<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];
$plan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($plan_id <= 0) {
	header('Location: workouts.php');
	exit;
}

$details = get_workout_plan_details($plan_id, $user_id);

// Group rows by workout plan and order exercises
$plan = null;
$exercises = [];
foreach ($details as $row) {
	if (!$plan) {
		$plan = [
			'id' => $row['id'],
			'name' => $row['name'],
			'description' => $row['description'],
			'difficulty' => $row['difficulty'],
			'creator_name' => $row['creator_name']
		];
	}
	if (!empty($row['workout_exercise_id'])) {
		$exercises[] = [
			'order_index' => (int)$row['order_index'],
			'exercise_name' => $row['exercise_name'],
			'sets' => $row['sets'],
			'reps' => $row['reps'],
			'weight' => $row['weight'],
			'duration_minutes' => $row['duration_minutes'],
			'rest_seconds' => $row['rest_seconds']
		];
	}
}

usort($exercises, function($a, $b) { return $a['order_index'] <=> $b['order_index']; });
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Workout Details - GymFit Hub</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container">
			<a class="navbar-brand" href="workouts.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub</a>
		</div>
	</nav>

	<div class="container py-4">
		<?php if (!$plan): ?>
			<div class="alert alert-warning">Workout plan not found or not accessible.</div>
			<a href="workouts.php" class="btn btn-secondary">Back to Workouts</a>
		<?php else: ?>
			<h2 class="mb-1"><?= h($plan['name']) ?></h2>
			<p class="text-muted mb-3">By <?= h($plan['creator_name']) ?> • <span class="badge bg-<?= $plan['difficulty']==='beginner'?'success':($plan['difficulty']==='intermediate'?'warning':'danger') ?>"><?= ucfirst($plan['difficulty']) ?></span></p>
			<p><?= nl2br(h($plan['description'] ?: '')) ?></p>

			<div class="card">
				<div class="card-header">Exercises</div>
				<div class="card-body">
					<?php if (empty($exercises)): ?>
						<p class="text-muted mb-0">No exercises added yet.</p>
					<?php else: ?>
						<div class="table-responsive">
							<table class="table table-hover">
								<thead>
									<tr>
										<th>#</th>
										<th>Exercise</th>
										<th>Sets</th>
										<th>Reps</th>
										<th>Weight</th>
										<th>Duration</th>
										<th>Rest</th>
									</tr>
								</thead>
								<tbody>
									<?php $i=1; foreach ($exercises as $ex): ?>
										<tr>
											<td><?= $i++ ?></td>
											<td><?= h($ex['exercise_name'] ?: 'General') ?></td>
											<td><?= (int)$ex['sets'] ?></td>
											<td><?= (int)$ex['reps'] ?></td>
											<td><?= $ex['weight'] ? $ex['weight'] . ' kg' : '-' ?></td>
											<td><?= $ex['duration_minutes'] ? $ex['duration_minutes'] . ' min' : '-' ?></td>
											<td><?= $ex['rest_seconds'] ? $ex['rest_seconds'] . ' s' : '-' ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<a href="workouts.php" class="btn btn-secondary mt-3">Back</a>
		<?php endif; ?>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
