<?php
require_once '../../includes/functions.php';
require_admin();

$error = '';
$success = '';

// Handle exercise creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exercise'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $muscle_group = trim($_POST['muscle_group'] ?? '');
        $equipment = trim($_POST['equipment'] ?? '');
        $difficulty = $_POST['difficulty'] ?? 'beginner';
        $instructions = trim($_POST['instructions'] ?? '');
        $video_url = trim($_POST['video_url'] ?? '');
        $image_url = trim($_POST['image_url'] ?? '');

        if ($name === '' || $muscle_group === '') {
            $error = 'Exercise name and muscle group are required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO exercises (name, description, muscle_group, equipment, difficulty, instructions, video_url, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $muscle_group, $equipment, $difficulty, $instructions, $video_url, $image_url]);
                $success = 'Exercise created successfully.';
            } catch (Exception $e) {
                log_error('Create exercise failed', ['error' => $e->getMessage()]);
                $error = 'Failed to create exercise.';
            }
        }
    }
}

// Handle exercise update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_exercise'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $exercise_id = (int)($_POST['exercise_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $muscle_group = trim($_POST['muscle_group'] ?? '');
        $equipment = trim($_POST['equipment'] ?? '');
        $difficulty = $_POST['difficulty'] ?? 'beginner';
        $instructions = trim($_POST['instructions'] ?? '');
        $video_url = trim($_POST['video_url'] ?? '');
        $image_url = trim($_POST['image_url'] ?? '');

        if ($name === '' || $muscle_group === '') {
            $error = 'Exercise name and muscle group are required.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE exercises SET name = ?, description = ?, muscle_group = ?, equipment = ?, difficulty = ?, instructions = ?, video_url = ?, image_url = ? WHERE id = ?");
                $stmt->execute([$name, $description, $muscle_group, $equipment, $difficulty, $instructions, $video_url, $image_url, $exercise_id]);
                $success = 'Exercise updated successfully.';
            } catch (Exception $e) {
                log_error('Update exercise failed', ['error' => $e->getMessage()]);
                $error = 'Failed to update exercise.';
            }
        }
    }
}

// Handle exercise deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_exercise'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $exercise_id = (int)($_POST['exercise_id'] ?? 0);
        try {
            // Check if exercise is used in any workout plans
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM workout_exercises WHERE exercise_id = ?");
            $stmt->execute([$exercise_id]);
            $usage_count = $stmt->fetchColumn();
            
            if ($usage_count > 0) {
                $error = 'Cannot delete exercise: It is used in ' . $usage_count . ' workout plan(s).';
            } else {
                $stmt = $pdo->prepare("DELETE FROM exercises WHERE id = ?");
                $stmt->execute([$exercise_id]);
                $success = 'Exercise deleted successfully.';
            }
        } catch (Exception $e) {
            log_error('Delete exercise failed', ['error' => $e->getMessage()]);
            $error = 'Failed to delete exercise.';
        }
    }
}

// Fetch all exercises
$search = trim($_GET['q'] ?? '');
$muscle_filter = trim($_GET['muscle'] ?? '');
$difficulty_filter = trim($_GET['difficulty'] ?? '');

$where_conditions = [];
$params = [];

if ($search !== '') {
    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($muscle_filter !== '') {
    $where_conditions[] = "muscle_group = ?";
    $params[] = $muscle_filter;
}

if ($difficulty_filter !== '') {
    $where_conditions[] = "difficulty = ?";
    $params[] = $difficulty_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$stmt = $pdo->prepare("SELECT * FROM exercises $where_clause ORDER BY name");
$stmt->execute($params);
$exercises = $stmt->fetchAll();

// Get unique muscle groups for filter
$stmt = $pdo->prepare("SELECT DISTINCT muscle_group FROM exercises WHERE muscle_group IS NOT NULL AND muscle_group != '' ORDER BY muscle_group");
$stmt->execute();
$muscle_groups = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Exercise Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 10px; }
        .difficulty-badge { font-size: 0.8em; }
        .exercise-image { max-width: 100px; max-height: 100px; object-fit: cover; border-radius: 8px; }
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
                    <li class="nav-item"><a class="nav-link" href="workouts.php">Workouts</a></li>
                    <li class="nav-item"><a class="nav-link active" href="exercises.php">Exercises</a></li>
                    <li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0"><i class="fas fa-dumbbell me-2"></i>Exercise Management</h2>
            <a class="btn btn-secondary" href="index.php">Back to Dashboard</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success" role="alert"><i class="fas fa-check-circle me-2"></i><?= h($success) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-plus me-2"></i>Add New Exercise</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="exerciseForm">
                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Exercise Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Muscle Group</label>
                                    <input type="text" name="muscle_group" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Equipment</label>
                                    <input type="text" name="equipment" class="form-control">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Difficulty</label>
                                <select name="difficulty" class="form-select">
                                    <option value="beginner">Beginner</option>
                                    <option value="intermediate">Intermediate</option>
                                    <option value="advanced">Advanced</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Instructions</label>
                                <textarea name="instructions" class="form-control" rows="4"></textarea>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Video URL (Optional)</label>
                                    <input type="url" name="video_url" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Image URL (Optional)</label>
                                    <input type="url" name="image_url" class="form-control">
                                </div>
                            </div>
                            
                            <button class="btn btn-primary" type="submit" name="create_exercise">
                                <i class="fas fa-plus me-1"></i>Add Exercise
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Exercise Library</h5>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editExerciseModal" style="display: none;" id="editBtn">
                                <i class="fas fa-edit me-1"></i>Edit
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <form method="GET" class="row g-3 mb-3">
                            <div class="col-md-4">
                                <input type="text" name="q" class="form-control" placeholder="Search exercises..." value="<?= h($search) ?>">
                            </div>
                            <div class="col-md-3">
                                <select name="muscle" class="form-select">
                                    <option value="">All Muscle Groups</option>
                                    <?php foreach ($muscle_groups as $group): ?>
                                        <option value="<?= h($group) ?>" <?= $muscle_filter === $group ? 'selected' : '' ?>><?= h($group) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="difficulty" class="form-select">
                                    <option value="">All Difficulties</option>
                                    <option value="beginner" <?= $difficulty_filter === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                                    <option value="intermediate" <?= $difficulty_filter === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                                    <option value="advanced" <?= $difficulty_filter === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                            </div>
                        </form>

                        <?php if (empty($exercises)): ?>
                            <p class="text-muted mb-0">No exercises found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Exercise</th>
                                            <th>Muscle Group</th>
                                            <th>Equipment</th>
                                            <th>Difficulty</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($exercises as $exercise): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($exercise['image_url']): ?>
                                                            <img src="<?= h($exercise['image_url']) ?>" alt="<?= h($exercise['name']) ?>" class="exercise-image me-3">
                                                        <?php endif; ?>
                                                        <div>
                                                            <strong><?= h($exercise['name']) ?></strong>
                                                            <?php if ($exercise['description']): ?>
                                                                <br><small class="text-muted"><?= h(substr($exercise['description'], 0, 50)) ?>...</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?= h($exercise['muscle_group']) ?></td>
                                                <td><?= h($exercise['equipment'] ?: 'Bodyweight') ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $exercise['difficulty'] === 'beginner' ? 'success' : ($exercise['difficulty'] === 'intermediate' ? 'warning' : 'danger') ?> difficulty-badge">
                                                        <?= ucfirst($exercise['difficulty']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editExercise(<?= htmlspecialchars(json_encode($exercise)) ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this exercise? This cannot be undone.');">
                                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                        <input type="hidden" name="exercise_id" value="<?= (int)$exercise['id'] ?>">
                                                        <button class="btn btn-sm btn-outline-danger" name="delete_exercise" type="submit">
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

    <!-- Edit Exercise Modal -->
    <div class="modal fade" id="editExerciseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Exercise</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <input type="hidden" name="exercise_id" id="edit_exercise_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Exercise Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Muscle Group</label>
                                <input type="text" name="muscle_group" id="edit_muscle_group" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Equipment</label>
                                <input type="text" name="equipment" id="edit_equipment" class="form-control">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Difficulty</label>
                            <select name="difficulty" id="edit_difficulty" class="form-select">
                                <option value="beginner">Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Instructions</label>
                            <textarea name="instructions" id="edit_instructions" class="form-control" rows="4"></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Video URL</label>
                                <input type="url" name="video_url" id="edit_video_url" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Image URL</label>
                                <input type="url" name="image_url" id="edit_image_url" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="update_exercise">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editExercise(exercise) {
            document.getElementById('edit_exercise_id').value = exercise.id;
            document.getElementById('edit_name').value = exercise.name;
            document.getElementById('edit_description').value = exercise.description || '';
            document.getElementById('edit_muscle_group').value = exercise.muscle_group;
            document.getElementById('edit_equipment').value = exercise.equipment || '';
            document.getElementById('edit_difficulty').value = exercise.difficulty;
            document.getElementById('edit_instructions').value = exercise.instructions || '';
            document.getElementById('edit_video_url').value = exercise.video_url || '';
            document.getElementById('edit_image_url').value = exercise.image_url || '';
            
            const modal = new bootstrap.Modal(document.getElementById('editExerciseModal'));
            modal.show();
        }
    </script>
</body>
</html>
