<?php
require_once '../../includes/functions.php';
require_admin();

$admin_id = $_SESSION['user_id'];

$error = '';
$success = '';

// Create challenge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_challenge'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$title = trim($_POST['title'] ?? '');
		$description = trim($_POST['description'] ?? '');
		$start_date = trim($_POST['start_date'] ?? '');
		$end_date = trim($_POST['end_date'] ?? '');
		$target_value = isset($_POST['target_value']) && $_POST['target_value'] !== '' ? (float)$_POST['target_value'] : 0;
		$target_unit = trim($_POST['target_unit'] ?? 'reps');
		$is_active = isset($_POST['is_active']) ? 1 : 0;

		if ($title === '' || $start_date === '' || $end_date === '' || $target_unit === '') {
			$error = 'Please fill in all required fields.';
		} elseif (strtotime($end_date) < strtotime($start_date)) {
			$error = 'End date must be after start date.';
		} else {
			$duration_days = (int)ceil((strtotime($end_date) - strtotime($start_date)) / 86400);
			$duration_days = max(1, $duration_days);
			try {
				$stmt = $pdo->prepare("INSERT INTO challenges (title, description, start_date, end_date, duration_days, target_value, target_unit, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
				$stmt->execute([$title, $description, $start_date, $end_date, $duration_days, $target_value, $target_unit, $is_active, $admin_id]);
				$success = 'Challenge created successfully.';
			} catch (Exception $e) {
				log_error('Create challenge failed', ['error' => $e->getMessage()]);
				$error = 'Failed to create challenge.';
			}
		}
	}
}

// Toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_active'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$challenge_id = (int)($_POST['challenge_id'] ?? 0);
		$set_active = (int)($_POST['set_active'] ?? 0);
		try {
			$stmt = $pdo->prepare("UPDATE challenges SET is_active = ? WHERE id = ?");
			$stmt->execute([$set_active, $challenge_id]);
			$success = 'Challenge status updated.';
		} catch (Exception $e) {
			log_error('Toggle challenge active failed', ['error' => $e->getMessage()]);
			$error = 'Failed to update status.';
		}
	}
}

// Delete challenge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_challenge'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$challenge_id = (int)($_POST['challenge_id'] ?? 0);
		try {
			$stmt = $pdo->prepare("DELETE FROM challenges WHERE id = ?");
			$stmt->execute([$challenge_id]);
			$success = 'Challenge deleted.';
		} catch (Exception $e) {
			log_error('Delete challenge failed', ['error' => $e->getMessage()]);
			$error = 'Failed to delete challenge.';
		}
	}
}

// Fetch challenges with participant counts
$stmt = $pdo->prepare("SELECT c.*, COALESCE(COUNT(cp.user_id),0) AS participant_count, u.name AS creator_name
	FROM challenges c
	LEFT JOIN challenge_participants cp ON cp.challenge_id = c.id
	LEFT JOIN users u ON u.id = c.created_by
	GROUP BY c.id
	ORDER BY c.created_at DESC");
$stmt->execute();
$challenges = $stmt->fetchAll();

// Fetch all users for participant management
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE is_active = 1 AND role = 'user' ORDER BY name");
$stmt->execute();
$all_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin - Challenges</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<style>
		.card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 10px; }
	</style>
</head>
<body class="bg-light">
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container">
			<a class="navbar-brand" href="../dashboard.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub Admin</a>
			<div class="collapse navbar-collapse">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item"><a class="nav-link" href="../dashboard.php">Dashboard</a></li>
					<li class="nav-item"><a class="nav-link active" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="../community.php">Community</a></li>
					<li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h2 class="mb-0"><i class="fas fa-trophy me-2"></i>Manage Challenges</h2>
			<a class="btn btn-secondary" href="../dashboard.php">Back</a>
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
						<div class="d-flex justify-content-between align-items-center">
							<span>Create Challenge</span>
							<button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#templateModal">
								<i class="fas fa-magic me-1"></i>Use Template
							</button>
						</div>
					</div>
					<div class="card-body">
						<form method="POST" class="row g-3">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="col-12">
								<label class="form-label">Title</label>
								<input type="text" name="title" class="form-control" required>
							</div>
							<div class="col-12">
								<label class="form-label">Description</label>
								<textarea name="description" class="form-control" rows="3"></textarea>
							</div>
							<div class="col-md-6">
								<label class="form-label">Start Date</label>
								<input type="date" name="start_date" class="form-control" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">End Date</label>
								<input type="date" name="end_date" class="form-control" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Target Value</label>
								<input type="number" step="0.1" name="target_value" class="form-control" value="0">
							</div>
							<div class="col-md-6">
								<label class="form-label">Target Unit</label>
								<select name="target_unit" class="form-select" required>
									<option value="">Select Unit</option>
									<option value="reps">Repetitions</option>
									<option value="push-ups">Push-ups</option>
									<option value="squats">Squats</option>
									<option value="pull-ups">Pull-ups</option>
									<option value="km">Kilometers</option>
									<option value="miles">Miles</option>
									<option value="minutes">Minutes</option>
									<option value="workouts">Workouts</option>
									<option value="days">Days</option>
									<option value="weeks">Weeks</option>
								</select>
							</div>
							<div class="col-12">
								<div class="form-check">
									<input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
									<label class="form-check-label" for="is_active">Active</label>
								</div>
							</div>
							<div class="col-12">
								<button class="btn btn-primary" type="submit" name="create_challenge"><i class="fas fa-plus me-1"></i>Create</button>
							</div>
						</form>
					</div>
				</div>
			</div>

			<div class="col-lg-8">
				<div class="card">
					<div class="card-header">Existing Challenges</div>
					<div class="card-body">
						<?php if (empty($challenges)): ?>
							<p class="text-muted mb-0">No challenges created yet.</p>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-hover align-middle">
									<thead>
										<tr>
											<th>Title</th>
											<th>Dates</th>
											<th>Target</th>
											<th>Participants</th>
											<th>Status</th>
											<th></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($challenges as $c): ?>
											<tr>
												<td>
													<strong><?= h($c['title']) ?></strong><br>
													<small class="text-muted">by <?= h($c['creator_name'] ?: 'Admin') ?></small>
												</td>
												<td><?= format_date($c['start_date']) ?> - <?= format_date($c['end_date']) ?></td>
												<td><?= h($c['target_value']) ?> <?= h($c['target_unit']) ?></td>
												<td><?= (int)$c['participant_count'] ?></td>
												<td>
													<span class="badge bg-<?= $c['is_active'] ? 'success' : 'secondary' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span>
												</td>
												<td class="text-end">
													<button class="btn btn-sm btn-outline-info me-1" data-bs-toggle="modal" data-bs-target="#participantsModal" data-challenge-id="<?= (int)$c['id'] ?>" data-challenge-title="<?= h($c['title']) ?>">
														<i class="fas fa-users me-1"></i>Manage
													</button>
													<form method="POST" style="display:inline;" class="me-2">
														<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
														<input type="hidden" name="challenge_id" value="<?= (int)$c['id'] ?>">
														<input type="hidden" name="set_active" value="<?= $c['is_active'] ? 0 : 1 ?>">
														<button class="btn btn-sm btn-outline-primary" name="toggle_active" type="submit">
															<i class="fas fa-power-off me-1"></i><?= $c['is_active'] ? 'Deactivate' : 'Activate' ?>
														</button>
													</form>
													<form method="POST" style="display:inline;" onsubmit="return confirm('Delete this challenge? This cannot be undone.');">
														<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
														<input type="hidden" name="challenge_id" value="<?= (int)$c['id'] ?>">
														<button class="btn btn-sm btn-outline-danger" name="delete_challenge" type="submit">
															<i class="fas fa-trash me-1"></i>Delete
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

	<!-- Participants Management Modal -->
	<div class="modal fade" id="participantsModal" tabindex="-1">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Manage Challenge Participants</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<h6>Add Participant</h6>
							<form id="addParticipantForm">
								<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
								<input type="hidden" name="action" value="add_participant">
								<input type="hidden" name="challenge_id" id="add_challenge_id">
								<div class="mb-3">
									<select name="user_id" class="form-select" required>
										<option value="">Select User</option>
										<?php foreach ($all_users as $user): ?>
											<option value="<?= (int)$user['id'] ?>"><?= h($user['name']) ?> (<?= h($user['email']) ?>)</option>
										<?php endforeach; ?>
									</select>
								</div>
								<button type="submit" class="btn btn-primary btn-sm">Add Participant</button>
							</form>
						</div>
						<div class="col-md-6">
							<h6>Current Participants</h6>
							<div id="participantsList">
								<p class="text-muted">Loading participants...</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Challenge Templates Modal -->
	<div class="modal fade" id="templateModal" tabindex="-1">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Challenge Templates</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<div class="row g-3">
						<div class="col-md-6">
							<div class="card h-100">
								<div class="card-body">
									<h6 class="card-title">30-Day Push-up Challenge</h6>
									<p class="card-text small">Build upper body strength with daily push-ups</p>
									<button class="btn btn-sm btn-primary" onclick="useTemplate('pushup')">Use Template</button>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="card h-100">
								<div class="card-body">
									<h6 class="card-title">30-Day Squat Challenge</h6>
									<p class="card-text small">Strengthen legs and glutes with daily squats</p>
									<button class="btn btn-sm btn-primary" onclick="useTemplate('squat')">Use Template</button>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="card h-100">
								<div class="card-body">
									<h6 class="card-title">Running Challenge</h6>
									<p class="card-text small">Improve cardiovascular fitness with running</p>
									<button class="btn btn-sm btn-primary" onclick="useTemplate('running')">Use Template</button>
								</div>
							</div>
						</div>
						<div class="col-md-6">
							<div class="card h-100">
								<div class="card-body">
									<h6 class="card-title">Workout Consistency</h6>
									<p class="card-text small">Build a consistent workout routine</p>
									<button class="btn btn-sm btn-primary" onclick="useTemplate('consistency')">Use Template</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		// Participants management
		const participantsModal = document.getElementById('participantsModal');
		participantsModal.addEventListener('show.bs.modal', function (event) {
			const button = event.relatedTarget;
			const challengeId = button.getAttribute('data-challenge-id');
			const challengeTitle = button.getAttribute('data-challenge-title');
			
			document.getElementById('add_challenge_id').value = challengeId;
			document.querySelector('#participantsModal .modal-title').textContent = `Manage Participants - ${challengeTitle}`;
			
			loadParticipants(challengeId);
		});

		// Load participants for a challenge
		async function loadParticipants(challengeId) {
			try {
				const response = await fetch('api/challenge_participants.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'get_participants',
						challenge_id: challengeId,
						csrf_token: '<?= generate_csrf_token() ?>'
					})
				});
				
				const data = await response.json();
				const participantsList = document.getElementById('participantsList');
				
				if (data.success) {
					if (data.participants.length === 0) {
						participantsList.innerHTML = '<p class="text-muted">No participants yet.</p>';
					} else {
						let html = '<div class="list-group">';
						data.participants.forEach(participant => {
							html += `
								<div class="list-group-item d-flex justify-content-between align-items-center">
									<div>
										<strong>${participant.name}</strong><br>
										<small class="text-muted">${participant.email}</small>
									</div>
									<button class="btn btn-sm btn-outline-danger" onclick="removeParticipant(${challengeId}, ${participant.user_id})">
										<i class="fas fa-times"></i> Remove
									</button>
								</div>
							`;
						});
						html += '</div>';
						participantsList.innerHTML = html;
					}
				} else {
					participantsList.innerHTML = '<p class="text-danger">Failed to load participants.</p>';
				}
			} catch (error) {
				document.getElementById('participantsList').innerHTML = '<p class="text-danger">Error loading participants.</p>';
			}
		}

		// Add participant
		document.getElementById('addParticipantForm').addEventListener('submit', async function(e) {
			e.preventDefault();
			const formData = new FormData(this);
			
			try {
				const response = await fetch('api/challenge_participants.php', {
					method: 'POST',
					body: formData
				});
				
				const data = await response.json();
				if (data.success) {
					alert('Participant added successfully!');
					loadParticipants(formData.get('challenge_id'));
					this.reset();
				} else {
					alert('Error: ' + data.error);
				}
			} catch (error) {
				alert('Error adding participant.');
			}
		});

		// Remove participant
		async function removeParticipant(challengeId, userId) {
			if (!confirm('Remove this participant from the challenge?')) return;
			
			try {
				const response = await fetch('api/challenge_participants.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'remove_participant',
						challenge_id: challengeId,
						user_id: userId,
						csrf_token: '<?= generate_csrf_token() ?>'
					})
				});
				
				const data = await response.json();
				if (data.success) {
					alert('Participant removed successfully!');
					loadParticipants(challengeId);
				} else {
					alert('Error: ' + data.error);
				}
			} catch (error) {
				alert('Error removing participant.');
			}
		}

		// Challenge templates
		function useTemplate(template) {
			const today = new Date();
			const endDate = new Date();
			endDate.setDate(today.getDate() + 30);
			
			const templates = {
				pushup: {
					title: '30-Day Push-up Challenge',
					description: 'Build upper body strength with daily push-ups. Start with 10 push-ups and gradually increase each day.',
					target_value: 100,
					target_unit: 'push-ups',
					start_date: today.toISOString().split('T')[0],
					end_date: endDate.toISOString().split('T')[0]
				},
				squat: {
					title: '30-Day Squat Challenge',
					description: 'Strengthen your legs and glutes with daily squats. Perfect for building lower body strength.',
					target_value: 150,
					target_unit: 'squats',
					start_date: today.toISOString().split('T')[0],
					end_date: endDate.toISOString().split('T')[0]
				},
				running: {
					title: '30-Day Running Challenge',
					description: 'Improve your cardiovascular fitness with daily running. Start with short distances and build up.',
					target_value: 50,
					target_unit: 'km',
					start_date: today.toISOString().split('T')[0],
					end_date: endDate.toISOString().split('T')[0]
				},
				consistency: {
					title: '30-Day Workout Consistency Challenge',
					description: 'Build a consistent workout routine. Complete at least one workout every day for 30 days.',
					target_value: 30,
					target_unit: 'workouts',
					start_date: today.toISOString().split('T')[0],
					end_date: endDate.toISOString().split('T')[0]
				}
			};
			
			const t = templates[template];
			if (t) {
				document.querySelector('input[name="title"]').value = t.title;
				document.querySelector('textarea[name="description"]').value = t.description;
				document.querySelector('input[name="target_value"]').value = t.target_value;
				document.querySelector('select[name="target_unit"]').value = t.target_unit;
				document.querySelector('input[name="start_date"]').value = t.start_date;
				document.querySelector('input[name="end_date"]').value = t.end_date;
				
				// Close modal
				const modal = bootstrap.Modal.getInstance(document.getElementById('templateModal'));
				modal.hide();
			}
		}
	</script>
</body>
</html>
