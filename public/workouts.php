<?php
require_once '../includes/functions.php';

// Require login
require_login();

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);
$is_admin = is_admin();

$error = '';
$success = '';

// Handle workout plan creation (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_workout'])) {
	if (!$is_admin) {
		$error = 'Only admin can create workout plans.';
	} elseif (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$name = trim($_POST['name']);
		$description = trim($_POST['description']);
		$difficulty = $_POST['difficulty'];
		$is_public = isset($_POST['is_public']) ? 1 : 0;

		if (empty($name)) {
			$error = 'Workout name is required.';
		} else {
			try {
				$stmt = $pdo->prepare("INSERT INTO workout_plans (user_id, name, description, difficulty, is_public) VALUES (?, ?, ?, ?, ?)");
				$stmt->execute([$user_id, $name, $description, $difficulty, $is_public]);
				$workout_id = $pdo->lastInsertId();
				$success = 'Workout plan created successfully!';
				header("Location: workout_edit.php?id=" . $workout_id);
				exit;
			} catch (Exception $e) {
				log_error('Workout creation failed', ['error' => $e->getMessage()]);
				$error = 'Failed to create workout plan. Please try again.';
			}
		}
	}
}

// Handle workout deletion (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_workout'])) {
	if (!$is_admin) {
		$error = 'Only admin can delete workout plans.';
	} elseif (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$workout_id = (int)$_POST['workout_id'];
		try {
			$stmt = $pdo->prepare("DELETE FROM workout_plans WHERE id = ? AND user_id = ?");
			$stmt->execute([$workout_id, $user_id]);
			if ($stmt->rowCount() > 0) {
				$success = 'Workout plan deleted successfully.';
			} else {
				$error = 'Workout plan not found or you do not have permission to delete it.';
			}
		} catch (Exception $e) {
			log_error('Workout deletion failed', ['error' => $e->getMessage()]);
			$error = 'Failed to delete workout plan. Please try again.';
		}
	}
}

// Get user's workout plans
$workout_plans = get_user_workout_plans($user_id);

// Get public workout plans
$public_workouts = get_public_workout_plans();

// Get all exercises for dropdown
$stmt = $pdo->prepare("SELECT * FROM exercises ORDER BY name");
$stmt->execute();
$exercises = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Workouts - GymFit Hub</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<style>
		.sidebar { background: #2c3e50; min-height: 100vh; }
		.sidebar .nav-link { color: #ecf0f1; padding: 12px 20px; border-radius: 8px; margin: 2px 0; }
		.sidebar .nav-link:hover { background: #34495e; color: white; }
		.sidebar .nav-link.active { background: #3498db; color: white; }
		.main-content { background: #f8f9fa; min-height: 100vh; }
		.card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 10px; }
		.workout-card { transition: transform 0.3s ease; }
		.workout-card:hover { transform: translateY(-3px); }
		.btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
		.btn-primary:hover { background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%); }
	</style>
</head>
<body>
	<div class="container-fluid">
		<div class="row">
			<!-- Sidebar -->
			<div class="col-md-3 col-lg-2 px-0">
				<div class="sidebar p-3">
					<div class="text-center mb-4">
						<h4 class="text-white">
							<i class="fas fa-dumbbell me-2"></i>GymFit Hub
						</h4>
					</div>
					
					<div class="text-center mb-4">
						<img src="<?= $user['profile_picture'] ?: 'https://via.placeholder.com/80' ?>" 
							 class="rounded-circle mb-2" width="80" height="80" alt="Profile">
						<h6 class="text-white mb-1"><?= h($user['name']) ?></h6>
						<small class="text-muted"><?= ucfirst($user['fitness_level']) ?> Level</small>
					</div>

					<nav class="nav flex-column">
						<a class="nav-link" href="dashboard.php">
							<i class="fas fa-tachometer-alt me-2"></i>Dashboard
						</a>
						<a class="nav-link active" href="workouts.php">
							<i class="fas fa-dumbbell me-2"></i>Workouts
						</a>
						<a class="nav-link" href="progress.php">
							<i class="fas fa-chart-line me-2"></i>Progress
						</a>
						<a class="nav-link" href="measurements.php">
							<i class="fas fa-ruler me-2"></i>Measurements
						</a>
						<a class="nav-link" href="community.php">
							<i class="fas fa-users me-2"></i>Community
						</a>
						<a class="nav-link" href="challenges.php">
							<i class="fas fa-trophy me-2"></i>Challenges
						</a>
						<a class="nav-link" href="notifications.php">
							<i class="fas fa-bell me-2"></i>Notifications
						</a>
						<a class="nav-link" href="profile.php">
							<i class="fas fa-user me-2"></i>Profile
						</a>
						<a class="nav-link" href="logout.php">
							<i class="fas fa-sign-out-alt me-2"></i>Logout
						</a>
					</nav>
				</div>
			</div>

			<!-- Main Content -->
			<div class="col-md-9 col-lg-10">
				<div class="main-content p-4">
					<!-- Header -->
					<div class="d-flex justify-content-between align-items-center mb-4">
						<div>
							<h2 class="mb-1">My Workouts</h2>
							<p class="text-muted mb-0"><?= $is_admin ? 'Create and manage workout plans' : 'Browse plans assigned by admin' ?></p>
						</div>
						<?php if ($is_admin): ?>
							<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createWorkoutModal">
								<i class="fas fa-plus me-2"></i>Create Workout
							</button>
						<?php endif; ?>
					</div>

					<?php if ($error): ?>
						<div class="alert alert-danger" role="alert">
							<i class="fas fa-exclamation-triangle me-2"></i><?= h($error) ?>
						</div>
					<?php endif; ?>

					<?php if ($success): ?>
						<div class="alert alert-success" role="alert">
							<i class="fas fa-check-circle me-2"></i><?= h($success) ?>
						</div>
					<?php endif; ?>

					<!-- My Workouts -->
					<div class="card mb-4">
						<div class="card-header">
							<h5 class="mb-0">
								<i class="fas fa-dumbbell me-2"></i>My Workout Plans
							</h5>
						</div>
						<div class="card-body">
							<?php if (empty($workout_plans)): ?>
								<div class="text-center py-4">
									<i class="fas fa-dumbbell fa-3x text-muted mb-3"></i>
									<p class="text-muted">No workout plans yet.</p>
									<?php if ($is_admin): ?>
										<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createWorkoutModal">
											<i class="fas fa-plus me-2"></i>Create Workout
										</button>
									<?php endif; ?>
								</div>
							<?php else: ?>
								<div class="row g-4">
									<?php foreach ($workout_plans as $workout): ?>
										<div class="col-md-6 col-lg-4">
											<div class="card workout-card h-100">
												<div class="card-body">
													<div class="d-flex justify-content-between align-items-start mb-3">
														<h5 class="card-title mb-0"><?= h($workout['name']) ?></h5>
														<span class="badge bg-<?= $workout['difficulty'] === 'beginner' ? 'success' : ($workout['difficulty'] === 'intermediate' ? 'warning' : 'danger') ?>"><?= ucfirst($workout['difficulty']) ?></span>
													</div>
													<p class="card-text text-muted"><?= h($workout['description']) ?></p>
													<div class="d-flex justify-content-between align-items-center mb-3">
														<small class="text-muted">
															<i class="fas fa-dumbbell me-1"></i><?= $workout['exercise_count'] ?> exercises
														</small>
														<?php if ($workout['is_public']): ?>
															<small class="text-success">
																<i class="fas fa-globe me-1"></i>Public
															</small>
														<?php endif; ?>
													</div>
													<div class="d-flex gap-2">
														<?php if ($is_admin): ?>
															<a href="workout_edit.php?id=<?= $workout['id'] ?>" class="btn btn-primary btn-sm flex-fill">
																<i class="fas fa-edit me-1"></i>Edit
															</a>
															<button class="btn btn-outline-danger btn-sm" 
																onclick="deleteWorkout(<?= $workout['id'] ?>, '<?= h($workout['name']) ?>')">
																<i class="fas fa-trash"></i>
															</button>
														<?php endif; ?>
														<a href="workout_view.php?id=<?= $workout['id'] ?>" class="btn btn-outline-primary btn-sm flex-fill">
															<i class="fas fa-eye me-1"></i>View
														</a>
													</div>
												</div>
											</div>
										</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- Public Workouts -->
				<div class="card">
					<div class="card-header">
						<h5 class="mb-0">
							<i class="fas fa-globe me-2"></i>Public Workout Plans
						</h5>
					</div>
					<div class="card-body">
						<?php if (empty($public_workouts)): ?>
							<p class="text-muted text-center mb-0">No public workout plans available.</p>
						<?php else: ?>
							<div class="row g-4">
								<?php foreach ($public_workouts as $workout): ?>
									<div class="col-md-6 col-lg-4">
										<div class="card workout-card h-100">
											<div class="card-body">
												<div class="d-flex justify-content-between align-items-start mb-3">
													<h5 class="card-title mb-0"><?= h($workout['name']) ?></h5>
													<span class="badge bg-<?= $workout['difficulty'] === 'beginner' ? 'success' : ($workout['difficulty'] === 'intermediate' ? 'warning' : 'danger') ?>"><?= ucfirst($workout['difficulty']) ?></span>
												</div>
												<p class="card-text text-muted"><?= h($workout['description']) ?></p>
												<div class="d-flex justify-content-between align-items-center mb-3">
													<small class="text-muted">
														<i class="fas fa-dumbbell me-1"></i><?= $workout['exercise_count'] ?> exercises
													</small>
													<small class="text-muted">by <?= h($workout['creator_name']) ?></small>
												</div>
												<a href="workout_view.php?id=<?= $workout['id'] ?>" class="btn btn-outline-primary btn-sm w-100">
													<i class="fas fa-eye me-1"></i>View Details
												</a>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Create Workout Modal (admin only) -->
	<?php if ($is_admin): ?>
	<div class="modal fade" id="createWorkoutModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Create New Workout Plan</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<form method="POST">
					<div class="modal-body">
						<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
						<div class="mb-3">
							<label for="name" class="form-label">Workout Name</label>
							<input type="text" class="form-control" id="name" name="name" required>
						</div>
						<div class="mb-3">
							<label for="description" class="form-label">Description</label>
							<textarea class="form-control" id="description" name="description" rows="3"></textarea>
						</div>
						<div class="mb-3">
							<label for="difficulty" class="form-label">Difficulty Level</label>
							<select class="form-select" id="difficulty" name="difficulty" required>
								<option value="beginner">Beginner</option>
								<option value="intermediate">Intermediate</option>
								<option value="advanced">Advanced</option>
							</select>
						</div>
						<div class="mb-3">
							<div class="form-check">
								<input class="form-check-input" type="checkbox" id="is_public" name="is_public">
								<label class="form-check-label" for="is_public">Make this workout public</label>
							</div>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" name="create_workout" class="btn btn-primary">Create Workout</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	<?php endif; ?>

	<!-- Delete Workout Modal -->
	<div class="modal fade" id="deleteWorkoutModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Delete Workout Plan</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<p>Are you sure you want to delete "<span id="workoutName"></span>"?</p>
					<p class="text-danger">This action cannot be undone.</p>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<form method="POST" style="display: inline;">
						<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
						<input type="hidden" name="workout_id" id="workoutId">
						<button type="submit" name="delete_workout" class="btn btn-danger" <?= $is_admin ? '' : 'disabled' ?>>Delete</button>
					</form>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		function deleteWorkout(workoutId, workoutName) {
			document.getElementById('workoutId').value = workoutId;
			document.getElementById('workoutName').textContent = workoutName;
			new bootstrap.Modal(document.getElementById('deleteWorkoutModal')).show();
		}
	</script>
</body>
</html>
