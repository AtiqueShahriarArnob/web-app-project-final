<?php
require_once '../includes/functions.php';
require_login();

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$name = trim($_POST['name'] ?? '');
		$email = trim($_POST['email'] ?? '');
		$fitness_level = $_POST['fitness_level'] ?? '';
		$goals = trim($_POST['goals'] ?? '');
		$height = $_POST['height'] !== '' ? (float)$_POST['height'] : null;
		$weight = $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;
		$date_of_birth = trim($_POST['date_of_birth'] ?? '');
		$bio = trim($_POST['bio'] ?? '');
		$profile_picture_path = null;

		// Basic validation
		if ($name === '' || $email === '') {
			$error = 'Name and email are required.';
		} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$error = 'Please provide a valid email address.';
		} elseif (!in_array($fitness_level, ['beginner','intermediate','advanced'], true)) {
			$error = 'Invalid fitness level.';
		} else {
			// Ensure email is unique for other users
			$existing = get_user_by_email($email);
			if ($existing && (int)$existing['id'] !== (int)$user_id) {
				$error = 'This email is already in use by another account.';
			}
		}

		// Handle optional profile picture upload
		if (!$error && isset($_FILES['profile_picture']) && is_uploaded_file($_FILES['profile_picture']['tmp_name'])) {
			$uploadDir = __DIR__ . '/uploads/profile_pictures';
			if (!is_dir($uploadDir)) {
				@mkdir($uploadDir, 0775, true);
			}
			$maxSize = 2 * 1024 * 1024; // 2MB
			if ($_FILES['profile_picture']['size'] > $maxSize) {
				$error = 'Profile picture must be 2MB or smaller.';
			} else {
				$finfo = new finfo(FILEINFO_MIME_TYPE);
				$mime = $finfo->file($_FILES['profile_picture']['tmp_name']);
				$allowed = [
					'image/jpeg' => '.jpg',
					'image/png' => '.png',
					'image/gif' => '.gif',
					'image/webp' => '.webp'
				];
				if (!isset($allowed[$mime])) {
					$error = 'Unsupported image format. Use JPG, PNG, GIF, or WEBP.';
				} else {
					$filename = bin2hex(random_bytes(8)) . $allowed[$mime];
					$dest = $uploadDir . '/' . $filename;
					if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $dest)) {
						$error = 'Failed to upload profile picture.';
					} else {
						$profile_picture_path = 'uploads/profile_pictures/' . $filename;
					}
				}
			}
		}

		// Persist updates
		if (!$error) {
			$fields = [
				'name' => $name,
				'email' => $email,
				'fitness_level' => $fitness_level,
				'goals' => $goals,
				'height' => $height,
				'weight' => $weight,
				'date_of_birth' => $date_of_birth !== '' ? $date_of_birth : null,
				'bio' => $bio,
			];
			if ($profile_picture_path) {
				$fields['profile_picture'] = $profile_picture_path;
			}
			try {
				update_user_profile($user_id, $fields);
				$success = 'Profile updated successfully.';
				$user = get_user_by_id($user_id); // refresh
			} catch (Exception $e) {
				log_error('Profile update failed', ['error' => $e->getMessage()]);
				$error = 'Failed to update profile.';
			}
		}
	}
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
	if (!verify_csrf_token($_POST['csrf_token'])) {
		$error = 'Invalid request. Please try again.';
	} else {
		$current_password = $_POST['current_password'] ?? '';
		$new_password = $_POST['new_password'] ?? '';
		$confirm_password = $_POST['confirm_password'] ?? '';

		if ($new_password === '' || strlen($new_password) < 6) {
			$error = 'New password must be at least 6 characters.';
		} elseif ($new_password !== $confirm_password) {
			$error = 'New password and confirmation do not match.';
		} elseif (!password_verify($current_password, $user['password_hash'])) {
			$error = 'Current password is incorrect.';
		} else {
			try {
				$hash = password_hash($new_password, PASSWORD_DEFAULT);
				update_user_password($user_id, $hash);
				$success = 'Password updated successfully.';
				$user = get_user_by_id($user_id);
			} catch (Exception $e) {
				log_error('Password update failed', ['error' => $e->getMessage()]);
				$error = 'Failed to update password.';
			}
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Profile - GymFit Hub</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<style>
		.profile-card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 10px; }
	</style>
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
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
					<li class="nav-item"><a class="nav-link active" href="profile.php">Profile</a></li>
					<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<h2 class="mb-3"><i class="fas fa-user me-2"></i>My Profile</h2>
		<?php if ($error): ?>
			<div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success" role="alert"><i class="fas fa-check-circle me-2"></i><?= h($success) ?></div>
		<?php endif; ?>
		<div class="row g-4">
			<div class="col-md-4">
				<div class="card profile-card p-3 text-center">
					<img src="<?= $user['profile_picture'] ?: 'https://via.placeholder.com/120' ?>" class="rounded-circle mx-auto mb-3" width="120" height="120" alt="Profile">
					<h5 class="mb-1"><?= h($user['name']) ?></h5>
					<p class="text-muted mb-0"><?= h($user['email']) ?></p>
				</div>
			</div>
			<div class="col-md-8">
				<div class="card profile-card mb-4">
					<div class="card-header">Edit Profile</div>
					<div class="card-body">
						<form method="POST" enctype="multipart/form-data" class="row g-3">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="col-md-6">
								<label class="form-label">Full Name</label>
								<input type="text" class="form-control" name="name" value="<?= h($user['name']) ?>" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Email</label>
								<input type="email" class="form-control" name="email" value="<?= h($user['email']) ?>" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Fitness Level</label>
								<select class="form-select" name="fitness_level" required>
									<option value="beginner" <?= $user['fitness_level']==='beginner'?'selected':'' ?>>Beginner</option>
									<option value="intermediate" <?= $user['fitness_level']==='intermediate'?'selected':'' ?>>Intermediate</option>
									<option value="advanced" <?= $user['fitness_level']==='advanced'?'selected':'' ?>>Advanced</option>
								</select>
							</div>
							<div class="col-md-6">
								<label class="form-label">Date of Birth</label>
								<input type="date" class="form-control" name="date_of_birth" value="<?= h($user['date_of_birth']) ?>">
							</div>
							<div class="col-md-6">
								<label class="form-label">Height (cm)</label>
								<input type="number" step="0.1" class="form-control" name="height" value="<?= h($user['height']) ?>">
							</div>
							<div class="col-md-6">
								<label class="form-label">Weight (kg)</label>
								<input type="number" step="0.1" class="form-control" name="weight" value="<?= h($user['weight']) ?>">
							</div>
							<div class="col-12">
								<label class="form-label">Goals</label>
								<textarea class="form-control" name="goals" rows="2"><?= h($user['goals']) ?></textarea>
							</div>
							<div class="col-12">
								<label class="form-label">Bio</label>
								<textarea class="form-control" name="bio" rows="3"><?= h($user['bio']) ?></textarea>
							</div>
							<div class="col-12">
								<label class="form-label">Profile Picture</label>
								<input type="file" class="form-control" name="profile_picture" accept="image/*">
								<small class="text-muted">Accepted: JPG, PNG, GIF, WEBP. Max 2MB.</small>
							</div>
							<div class="col-12">
								<button class="btn btn-primary" type="submit" name="update_profile">
									<i class="fas fa-save me-1"></i>Save Changes
								</button>
							</div>
						</form>
					</div>
				</div>

				<div class="card profile-card">
					<div class="card-header">Change Password</div>
					<div class="card-body">
						<form method="POST" class="row g-3">
							<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
							<div class="col-md-4">
								<label class="form-label">Current Password</label>
								<input type="password" class="form-control" name="current_password" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">New Password</label>
								<input type="password" class="form-control" name="new_password" minlength="6" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Confirm Password</label>
								<input type="password" class="form-control" name="confirm_password" minlength="6" required>
							</div>
							<div class="col-12">
								<button class="btn btn-outline-primary" type="submit" name="change_password">
									<i class="fas fa-key me-1"></i>Update Password
								</button>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
