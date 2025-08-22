<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

$error = '';
$success = '';

// Handle delete measurement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_measurement'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$measurement_id = (int)($_POST['measurement_id'] ?? 0);
		try {
			if (delete_body_measurement($measurement_id, $user_id)) {
				$success = 'Measurement deleted.';
			} else {
				$error = 'Failed to delete measurement.';
			}
		} catch (Exception $e) {
			log_error('Delete measurement failed', ['error' => $e->getMessage()]);
			$error = 'Failed to delete measurement.';
		}
	}
}

// Handle update measurement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_measurement'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$measurement_id = (int)($_POST['measurement_id'] ?? 0);
		$date = trim($_POST['date'] ?? '');
		$weight = isset($_POST['weight']) && $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;
		$bmi_input = isset($_POST['bmi']) && $_POST['bmi'] !== '' ? (float)$_POST['bmi'] : null;
		$body_fat_percentage = isset($_POST['body_fat_percentage']) && $_POST['body_fat_percentage'] !== '' ? (float)$_POST['body_fat_percentage'] : null;
		$chest_cm = isset($_POST['chest_cm']) && $_POST['chest_cm'] !== '' ? (float)$_POST['chest_cm'] : null;
		$waist_cm = isset($_POST['waist_cm']) && $_POST['waist_cm'] !== '' ? (float)$_POST['waist_cm'] : null;
		$hips_cm = isset($_POST['hips_cm']) && $_POST['hips_cm'] !== '' ? (float)$_POST['hips_cm'] : null;
		$biceps_cm = isset($_POST['biceps_cm']) && $_POST['biceps_cm'] !== '' ? (float)$_POST['biceps_cm'] : null;
		$thighs_cm = isset($_POST['thighs_cm']) && $_POST['thighs_cm'] !== '' ? (float)$_POST['thighs_cm'] : null;
		$notes = trim($_POST['notes'] ?? '');

		if ($date === '') {
			$error = 'Date is required.';
		}

		// Auto BMI if not provided but weight present
		$bmi = $bmi_input;
		if (!$error && $bmi === null && $weight !== null && !empty($user['height'])) {
			$bmi = round(calculate_bmi($weight, (float)$user['height']), 2);
		}

		if (!$error) {
			$fields = [
				'date' => $date,
				'weight' => $weight,
				'bmi' => $bmi,
				'body_fat_percentage' => $body_fat_percentage,
				'chest_cm' => $chest_cm,
				'waist_cm' => $waist_cm,
				'hips_cm' => $hips_cm,
				'biceps_cm' => $biceps_cm,
				'thighs_cm' => $thighs_cm,
				'notes' => $notes
			];
			try {
				update_body_measurement($measurement_id, $user_id, $fields);
				$success = 'Measurement updated.';
			} catch (Exception $e) {
				log_error('Update measurement failed', ['error' => $e->getMessage()]);
				$error = 'Failed to update measurement.';
			}
		}
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_measurement'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$date = trim($_POST['date'] ?? date('Y-m-d'));
		$weight = isset($_POST['weight']) && $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;
		$bmi_input = isset($_POST['bmi']) && $_POST['bmi'] !== '' ? (float)$_POST['bmi'] : null;
		$body_fat_percentage = isset($_POST['body_fat_percentage']) && $_POST['body_fat_percentage'] !== '' ? (float)$_POST['body_fat_percentage'] : null;
		$chest_cm = $_POST['chest_cm'] !== '' ? (float)$_POST['chest_cm'] : null;
		$waist_cm = $_POST['waist_cm'] !== '' ? (float)$_POST['waist_cm'] : null;
		$hips_cm = $_POST['hips_cm'] !== '' ? (float)$_POST['hips_cm'] : null;
		$biceps_cm = $_POST['biceps_cm'] !== '' ? (float)$_POST['biceps_cm'] : null;
		$thighs_cm = $_POST['thighs_cm'] !== '' ? (float)$_POST['thighs_cm'] : null;
		$notes = trim($_POST['notes'] ?? '');

		$bmi = $bmi_input;
		if ($bmi === null && $weight !== null && !empty($user['height'])) {
			$bmi = round(calculate_bmi($weight, (float)$user['height']), 2);
		}

		try {
			log_body_measurements(
				$user_id,
				$date,
				$weight,
				$bmi,
				$body_fat_percentage,
				$chest_cm,
				$waist_cm,
				$hips_cm,
				$biceps_cm,
				$thighs_cm,
				$notes
			);
			$success = 'Measurements logged successfully.';
		} catch (Exception $e) {
			log_error('Log measurements failed', ['error' => $e->getMessage()]);
			$error = 'Failed to save measurements.';
		}
	}
}

$measurements = get_user_measurements($user_id, 20);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Measurements - GymFit Hub</title>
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
					<li class="nav-item"><a class="nav-link active" href="measurements.php">Measurements</a></li>
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<h2 class="mb-4"><i class="fas fa-ruler me-2"></i>Body Measurements</h2>

		<?php if ($error): ?>
			<div class="alert alert-danger"><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success"><?= h($success) ?></div>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-lg-5">
				<div class="card">
					<div class="card-header">Log Measurements</div>
					<div class="card-body">
						<form method="POST">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="mb-3">
								<label class="form-label">Date</label>
								<input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Weight (kg)</label>
									<input type="number" step="0.1" name="weight" class="form-control">
								</div>
								<div class="col-md-6 mb-3">
									<label class="form-label">BMI (optional)</label>
									<input type="number" step="0.1" name="bmi" class="form-control" placeholder="auto if blank">
								</div>
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Body Fat % (optional)</label>
									<input type="number" step="0.1" name="body_fat_percentage" class="form-control">
								</div>
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Chest (cm)</label>
									<input type="number" step="0.1" name="chest_cm" class="form-control">
								</div>
								<div class="col-md-6 mb-3">
									<label class="form-label">Waist (cm)</label>
									<input type="number" step="0.1" name="waist_cm" class="form-control">
								</div>
							</div>
							<div class="row">
								<div class="col-md-6 mb-3">
									<label class="form-label">Hips (cm)</label>
									<input type="number" step="0.1" name="hips_cm" class="form-control">
								</div>
								<div class="col-md-6 mb-3">
									<label class="form-label">Biceps (cm)</label>
									<input type="number" step="0.1" name="biceps_cm" class="form-control">
								</div>
							</div>
							<div class="mb-3">
								<label class="form-label">Thighs (cm)</label>
								<input type="number" step="0.1" name="thighs_cm" class="form-control">
							</div>
							<div class="mb-3">
								<label class="form-label">Notes</label>
								<textarea name="notes" class="form-control" rows="3"></textarea>
							</div>
							<button type="submit" name="add_measurement" class="btn btn-primary w-100">
								<i class="fas fa-save me-1"></i>Save
							</button>
						</form>
					</div>
				</div>
			</div>

			<div class="col-lg-7">
				<div class="card">
					<div class="card-header">Recent Measurements</div>
					<div class="card-body">
						<?php if (empty($measurements)): ?>
							<p class="text-muted mb-0">No measurements yet.</p>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-hover align-middle">
									<thead>
										<tr>
											<th>Date</th>
											<th>Weight</th>
											<th>BMI</th>
											<th>Body Fat %</th>
											<th>Chest</th>
											<th>Waist</th>
											<th>Hips</th>
											<th class="text-end">Actions</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($measurements as $m): ?>
											<tr>
												<td><?= format_date($m['date']) ?></td>
												<td><?= $m['weight'] ? $m['weight'] . ' kg' : '-' ?></td>
												<td><?= $m['bmi'] ?: '-' ?></td>
												<td><?= isset($m['body_fat_percentage']) && $m['body_fat_percentage'] !== null ? $m['body_fat_percentage'] . ' %' : '-' ?></td>
												<td><?= $m['chest_cm'] ? $m['chest_cm'] . ' cm' : '-' ?></td>
												<td><?= $m['waist_cm'] ? $m['waist_cm'] . ' cm' : '-' ?></td>
												<td><?= $m['hips_cm'] ? $m['hips_cm'] . ' cm' : '-' ?></td>
												<td class="text-end">
													<button class="btn btn-sm btn-outline-primary me-2" 
														data-bs-toggle="modal" data-bs-target="#editMeasurementModal"
														data-id="<?= (int)$m['id'] ?>"
														data-date="<?= h($m['date']) ?>"
														data-weight="<?= h($m['weight']) ?>"
														data-bmi="<?= h($m['bmi']) ?>"
														data-bfp="<?= h($m['body_fat_percentage']) ?>"
														data-chest="<?= h($m['chest_cm']) ?>"
														data-waist="<?= h($m['waist_cm']) ?>"
														data-hips="<?= h($m['hips_cm']) ?>"
														data-biceps="<?= h($m['biceps_cm']) ?>"
														data-thighs="<?= h($m['thighs_cm']) ?>"
														data-notes="<?= h($m['notes']) ?>">
															<i class="fas fa-edit"></i>
														</button>
													<form method="POST" style="display:inline;" onsubmit="return confirm('Delete this entry?');">
														<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
														<input type="hidden" name="measurement_id" value="<?= (int)$m['id'] ?>">
														<button class="btn btn-sm btn-outline-danger" name="delete_measurement" type="submit"><i class="fas fa-trash"></i></button>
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

	<!-- Edit Measurement Modal -->
	<div class="modal fade" id="editMeasurementModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Edit Measurement</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<form method="POST">
					<div class="modal-body">
						<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
						<input type="hidden" name="measurement_id" id="m_id">
						<div class="mb-3">
							<label class="form-label">Date</label>
							<input type="date" class="form-control" name="date" id="m_date" required>
						</div>
						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Weight (kg)</label>
								<input type="number" step="0.1" class="form-control" name="weight" id="m_weight">
							</div>
							<div class="col-md-6 mb-3">
								<label class="form-label">BMI</label>
								<input type="number" step="0.1" class="form-control" name="bmi" id="m_bmi">
							</div>
						</div>
						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Body Fat %</label>
								<input type="number" step="0.1" class="form-control" name="body_fat_percentage" id="m_bfp">
							</div>
						</div>
						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Chest (cm)</label>
								<input type="number" step="0.1" class="form-control" name="chest_cm" id="m_chest">
							</div>
							<div class="col-md-6 mb-3">
								<label class="form-label">Waist (cm)</label>
								<input type="number" step="0.1" class="form-control" name="waist_cm" id="m_waist">
							</div>
						</div>
						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Hips (cm)</label>
								<input type="number" step="0.1" class="form-control" name="hips_cm" id="m_hips">
							</div>
							<div class="col-md-6 mb-3">
								<label class="form-label">Biceps (cm)</label>
								<input type="number" step="0.1" class="form-control" name="biceps_cm" id="m_biceps">
							</div>
						</div>
						<div class="mb-3">
							<label class="form-label">Thighs (cm)</label>
							<input type="number" step="0.1" class="form-control" name="thighs_cm" id="m_thighs">
						</div>
						<div class="mb-3">
							<label class="form-label">Notes</label>
							<textarea class="form-control" rows="3" name="notes" id="m_notes"></textarea>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" name="update_measurement" class="btn btn-primary">Save Changes</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		const editModal = document.getElementById('editMeasurementModal');
		editModal.addEventListener('show.bs.modal', event => {
			const button = event.relatedTarget;
			document.getElementById('m_id').value = button.getAttribute('data-id') || '';
			document.getElementById('m_date').value = (button.getAttribute('data-date') || '').substring(0,10);
			document.getElementById('m_weight').value = button.getAttribute('data-weight') || '';
			document.getElementById('m_bmi').value = button.getAttribute('data-bmi') || '';
			document.getElementById('m_bfp').value = button.getAttribute('data-bfp') || '';
			document.getElementById('m_chest').value = button.getAttribute('data-chest') || '';
			document.getElementById('m_waist').value = button.getAttribute('data-waist') || '';
			document.getElementById('m_hips').value = button.getAttribute('data-hips') || '';
			document.getElementById('m_biceps').value = button.getAttribute('data-biceps') || '';
			document.getElementById('m_thighs').value = button.getAttribute('data-thighs') || '';
			document.getElementById('m_notes').value = button.getAttribute('data-notes') || '';
		});
	</script>
</body>
</html>
