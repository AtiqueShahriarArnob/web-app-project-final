<?php
require_once '../../includes/functions.php';
require_admin();

$error = '';
$success = '';

// Handle workout creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_workout'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $difficulty = $_POST['difficulty'] ?? 'beginner';
        $is_public = isset($_POST['is_public']) ? 1 : 0;
        $assigned_user_id = isset($_POST['assigned_user_id']) && $_POST['assigned_user_id'] !== '' ? (int)$_POST['assigned_user_id'] : null;

        if ($name === '') {
            $error = 'Workout name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO workout_plans (user_id, name, description, difficulty, is_public) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$assigned_user_id ?: $_SESSION['user_id'], $name, $description, $difficulty, $is_public]);
                $workout_id = $pdo->lastInsertId();
                
                // Add exercises if provided
                if (isset($_POST['exercises']) && is_array($_POST['exercises'])) {
                    foreach ($_POST['exercises'] as $index => $exercise) {
                        if (!empty($exercise['exercise_id'])) {
                            $stmt = $pdo->prepare("INSERT INTO workout_exercises (workout_plan_id, exercise_id, sets, reps, weight, duration_minutes, rest_seconds, order_index) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([
                                $workout_id,
                                $exercise['exercise_id'],
                                $exercise['sets'] ?? 3,
                                $exercise['reps'] ?? 10,
                                $exercise['weight'] ?? 0,
                                $exercise['duration_minutes'] ?? 0,
                                $exercise['rest_seconds'] ?? 60,
                                $index + 1
                            ]);
                        }
                    }
                }
                
                $success = 'Workout plan created successfully.';
            } catch (Exception $e) {
                log_error('Create workout failed', ['error' => $e->getMessage()]);
                $error = 'Failed to create workout plan.';
            }
        }
    }
}

// Handle workout deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_workout'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $workout_id = (int)($_POST['workout_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM workout_plans WHERE id = ?");
            $stmt->execute([$workout_id]);
            $success = 'Workout plan deleted.';
        } catch (Exception $e) {
            log_error('Delete workout failed', ['error' => $e->getMessage()]);
            $error = 'Failed to delete workout plan.';
        }
    }
}

// Fetch all workout plans with user info
$stmt = $pdo->prepare("
    SELECT wp.*, u.name AS user_name, 
           COUNT(we.id) AS exercise_count,
           COUNT(DISTINCT pl.user_id) AS user_count
    FROM workout_plans wp
    LEFT JOIN users u ON u.id = wp.user_id
    LEFT JOIN workout_exercises we ON we.workout_plan_id = wp.id
    LEFT JOIN progress_logs pl ON pl.workout_plan_id = wp.id
    GROUP BY wp.id
    ORDER BY wp.created_at DESC
");
$stmt->execute();
$workouts = $stmt->fetchAll();

// Fetch all exercises for dropdown
$stmt = $pdo->prepare("SELECT id, name, muscle_group, difficulty FROM exercises ORDER BY name");
$stmt->execute();
$exercises = $stmt->fetchAll();

// Fetch all users for assignment
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Workout Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 10px; }
        .exercise-row { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 10px; }
        .difficulty-badge { font-size: 0.8em; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub Admin</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php">Users</a></li>
                    <li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
                    <li class="nav-item"><a class="nav-link active" href="workouts.php">Workouts</a></li>
                    <li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0"><i class="fas fa-dumbbell me-2"></i>Workout Management</h2>
            <a class="btn btn-secondary" href="index.php">Back to Dashboard</a>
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
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-plus me-2"></i>Create New Workout Plan</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="workoutForm">
                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Workout Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Difficulty</label>
                                    <select name="difficulty" class="form-select">
                                        <option value="beginner">Beginner</option>
                                        <option value="intermediate">Intermediate</option>
                                        <option value="advanced">Advanced</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Assign to User (Optional)</label>
                                    <select name="assigned_user_id" class="form-select">
                                        <option value="">General Workout</option>
                                        <?php foreach ($users as $user): ?>
                                            <option value="<?= (int)$user['id'] ?>"><?= h($user['name']) ?> (<?= h($user['email']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_public" name="is_public" checked>
                                    <label class="form-check-label" for="is_public">Public Workout (visible to all users)</label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Exercises</label>
                                <div id="exercisesContainer">
                                    <div class="exercise-row">
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <select name="exercises[0][exercise_id]" class="form-select" required>
                                                    <option value="">Select Exercise</option>
                                                    <?php foreach ($exercises as $exercise): ?>
                                                        <option value="<?= (int)$exercise['id'] ?>"><?= h($exercise['name']) ?> (<?= h($exercise['muscle_group']) ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="exercises[0][sets]" class="form-control" placeholder="Sets" value="3" min="1" required>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="exercises[0][reps]" class="form-control" placeholder="Reps" value="10" min="1" required>
                                            </div>
                                            <div class="col-md-2">
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-exercise"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="addExercise">
                                    <i class="fas fa-plus me-1"></i>Add Exercise
                                </button>
                            </div>
                            
                            <button class="btn btn-primary" type="submit" name="create_workout">
                                <i class="fas fa-plus me-1"></i>Create Workout Plan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Existing Workout Plans</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($workouts)): ?>
                            <p class="text-muted mb-0">No workout plans created yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Difficulty</th>
                                            <th>Exercises</th>
                                            <th>Users</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($workouts as $workout): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= h($workout['name']) ?></strong><br>
                                                    <small class="text-muted">by <?= h($workout['user_name'] ?: 'Admin') ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $workout['difficulty'] === 'beginner' ? 'success' : ($workout['difficulty'] === 'intermediate' ? 'warning' : 'danger') ?> difficulty-badge">
                                                        <?= ucfirst($workout['difficulty']) ?>
                                                    </span>
                                                </td>
                                                <td><?= (int)$workout['exercise_count'] ?> exercises</td>
                                                <td><?= (int)$workout['user_count'] ?> users</td>
                                                <td>
                                                    <span class="badge bg-<?= $workout['is_public'] ? 'success' : 'secondary' ?>">
                                                        <?= $workout['is_public'] ? 'Public' : 'Private' ?>
                                                    </span>
                                                </td>
                                                <td><?= format_date($workout['created_at']) ?></td>
                                                <td class="text-end">
                                                    <a href="../workout_view.php?id=<?= (int)$workout['id'] ?>" class="btn btn-sm btn-outline-primary me-1" target="_blank">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="../workout_edit.php?id=<?= (int)$workout['id'] ?>" class="btn btn-sm btn-outline-warning me-1" target="_blank">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this workout plan? This cannot be undone.');">
                                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                        <input type="hidden" name="workout_id" value="<?= (int)$workout['id'] ?>">
                                                        <button class="btn btn-sm btn-outline-danger" name="delete_workout" type="submit">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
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
    <script>
        let exerciseIndex = 1;
        
        document.getElementById('addExercise').addEventListener('click', function() {
            const container = document.getElementById('exercisesContainer');
            const newRow = document.createElement('div');
            newRow.className = 'exercise-row';
            newRow.innerHTML = `
                <div class="row g-2">
                    <div class="col-md-6">
                        <select name="exercises[${exerciseIndex}][exercise_id]" class="form-select" required>
                            <option value="">Select Exercise</option>
                            <?php foreach ($exercises as $exercise): ?>
                                <option value="<?= (int)$exercise['id'] ?>"><?= h($exercise['name']) ?> (<?= h($exercise['muscle_group']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="exercises[${exerciseIndex}][sets]" class="form-control" placeholder="Sets" value="3" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="exercises[${exerciseIndex}][reps]" class="form-control" placeholder="Reps" value="10" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-exercise"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
            container.appendChild(newRow);
            exerciseIndex++;
        });
        
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-exercise') || e.target.closest('.remove-exercise')) {
                const exerciseRow = e.target.closest('.exercise-row');
                if (exerciseRow && document.querySelectorAll('.exercise-row').length > 1) {
                    exerciseRow.remove();
                }
            }
        });
    </script>
</body>
</html>
