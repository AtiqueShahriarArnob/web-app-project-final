<?php
require_once '../../includes/functions.php';
require_admin();

$error = '';
$success = '';

$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
		$error = 'Invalid request. Please try again.';
	} else {
		if (isset($_POST['create_user'])) {
			$name = trim($_POST['name'] ?? '');
			$email = trim($_POST['email'] ?? '');
			$password = trim($_POST['password'] ?? '');
			$role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
			$is_active = isset($_POST['is_active']) ? 1 : 0;
			if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
				$error = 'Provide valid name, email and a password of at least 6 characters.';
			} else {
				try {
					admin_create_user($name, $email, $password, $role, $is_active);
					$success = 'User created successfully.';
				} catch (Exception $e) {
					log_error('Admin create user failed', ['error' => $e->getMessage()]);
					$error = $e->getMessage();
				}
			}
		}
		if (isset($_POST['update_user'])) {
			$user_id = (int)$_POST['user_id'];
			$fields = [
				'name' => trim($_POST['name'] ?? ''),
				'email' => trim($_POST['email'] ?? ''),
				'role' => ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user',
				'is_active' => isset($_POST['is_active']) ? 1 : 0,
			];
			if ($fields['name'] === '' || $fields['email'] === '' || !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
				$error = 'Valid name and email are required.';
			} else {
				try {
					admin_update_user_fields($user_id, $fields);
					$success = 'User updated.';
				} catch (Exception $e) {
					log_error('Admin update user failed', ['error' => $e->getMessage()]);
					$error = 'Failed to update user.';
				}
			}
		}
		if (isset($_POST['delete_user'])) {
			$user_id = (int)$_POST['user_id'];
			try {
				admin_delete_user($user_id);
				$success = 'User deleted.';
			} catch (Exception $e) {
				log_error('Admin delete user failed', ['error' => $e->getMessage()]);
				$error = 'Failed to delete user.';
			}
		}
		if (isset($_POST['reset_password'])) {
			$user_id = (int)$_POST['user_id'];
			$new_password = trim($_POST['new_password'] ?? '');
			if (strlen($new_password) < 6) {
				$error = 'New password must be at least 6 characters.';
			} else {
				try {
					admin_reset_user_password($user_id, $new_password);
					$success = 'Password reset successfully.';
				} catch (Exception $e) {
					log_error('Admin reset password failed', ['error' => $e->getMessage()]);
					$error = 'Failed to reset password.';
				}
			}
		}
	}
}

$total_users = admin_count_users($search);
$users = admin_list_users($search, $limit, $offset);
$total_pages = max(1, (int)ceil($total_users / $limit));
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin - Users</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container">
			<a class="navbar-brand" href="../dashboard.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub Admin</a>
			<div class="collapse navbar-collapse">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item"><a class="nav-link" href="../dashboard.php">Dashboard</a></li>
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link active" href="users.php">Users</a></li>
					<li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h2 class="mb-0"><i class="fas fa-users me-2"></i>Manage Users</h2>
			<a class="btn btn-secondary" href="../dashboard.php">Back</a>
		</div>

		<?php if ($error): ?>
			<div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success" role="alert"><i class="fas fa-check-circle me-2"></i><?= h($success) ?></div>
		<?php endif; ?>

		<div class="card mb-4">
			<div class="card-header">Add User</div>
			<div class="card-body">
				<form method="POST" class="row g-3">
					<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
					<div class="col-md-4">
						<label class="form-label">Name</label>
						<input type="text" class="form-control" name="name" required>
					</div>
					<div class="col-md-4">
						<label class="form-label">Email</label>
						<input type="email" class="form-control" name="email" required>
					</div>
					<div class="col-md-4">
						<label class="form-label">Password</label>
						<input type="password" class="form-control" name="password" minlength="6" required>
					</div>
					<div class="col-md-3">
						<label class="form-label">Role</label>
						<select class="form-select" name="role">
							<option value="user">User</option>
							<option value="admin">Admin</option>
						</select>
					</div>
					<div class="col-md-3 d-flex align-items-end">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" id="a_active" name="is_active" checked>
							<label class="form-check-label" for="a_active">Active</label>
						</div>
					</div>
					<div class="col-md-6 d-flex align-items-end justify-content-end">
						<button class="btn btn-primary" type="submit" name="create_user"><i class="fas fa-plus me-1"></i>Add</button>
					</div>
				</form>
			</div>
		</div>

		<form class="input-group mb-3" method="GET">
			<input type="text" class="form-control" name="q" placeholder="Search name or email" value="<?= h($search) ?>">
			<button class="btn btn-outline-primary" type="submit"><i class="fas fa-search"></i></button>
		</form>

		<div class="card">
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-hover align-middle">
						<thead>
							<tr>
								<th>Name</th>
								<th>Email</th>
								<th>Role</th>
								<th>Status</th>
								<th>Created</th>
								<th class="text-end">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($users as $u): ?>
								<tr>
									<td><?= h($u['name']) ?></td>
									<td><?= h($u['email']) ?></td>
									<td><span class="badge bg-<?= $u['role']==='admin'?'danger':'secondary' ?>"><?= h(ucfirst($u['role'])) ?></span></td>
									<td><span class="badge bg-<?= $u['is_active']?'success':'secondary' ?>"><?= $u['is_active']?'Active':'Inactive' ?></span></td>
									<td><?= format_datetime($u['created_at']) ?></td>
									<td class="text-end">
										<button class="btn btn-sm btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#editUserModal"
											data-id="<?= (int)$u['id'] ?>" data-name="<?= h($u['name']) ?>" data-email="<?= h($u['email']) ?>" data-role="<?= h($u['role']) ?>" data-active="<?= (int)$u['is_active'] ?>">
											<i class="fas fa-edit"></i>
										</button>
										<button class="btn btn-sm btn-outline-warning me-2" data-bs-toggle="modal" data-bs-target="#resetPasswordModal" data-id="<?= (int)$u['id'] ?>">
											<i class="fas fa-key"></i>
										</button>
										<form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user? This cannot be undone.');">
											<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
											<input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
											<button class="btn btn-sm btn-outline-danger" name="delete_user" type="submit"><i class="fas fa-trash"></i></button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<nav class="mt-3">
					<ul class="pagination justify-content-center">
						<?php if ($page > 1): ?>
							<li class="page-item"><a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $page-1 ?>">Prev</a></li>
						<?php endif; ?>
						<?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
							<li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a></li>
						<?php endfor; ?>
						<?php if ($page < $total_pages): ?>
							<li class="page-item"><a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $page+1 ?>">Next</a></li>
						<?php endif; ?>
					</ul>
				</nav>
			</div>
		</div>
	</div>

	<!-- Edit User Modal -->
	<div class="modal fade" id="editUserModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Edit User</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<form method="POST">
					<div class="modal-body">
						<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
						<input type="hidden" name="user_id" id="e_id">
						<div class="mb-3">
							<label class="form-label">Name</label>
							<input type="text" class="form-control" name="name" id="e_name" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Email</label>
							<input type="email" class="form-control" name="email" id="e_email" required>
						</div>
						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Role</label>
								<select class="form-select" name="role" id="e_role">
									<option value="user">User</option>
									<option value="admin">Admin</option>
								</select>
							</div>
							<div class="col-md-6 mb-3 d-flex align-items-end">
								<div class="form-check">
									<input class="form-check-input" type="checkbox" id="e_active" name="is_active">
									<label class="form-check-label" for="e_active">Active</label>
								</div>
							</div>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary" name="update_user">Save Changes</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Reset Password Modal -->
	<div class="modal fade" id="resetPasswordModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Reset Password</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<form method="POST">
					<div class="modal-body">
						<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
						<input type="hidden" name="user_id" id="r_id">
						<div class="mb-3">
							<label class="form-label">New Password</label>
							<input type="password" class="form-control" name="new_password" minlength="6" required>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-warning" name="reset_password">Reset</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		const editModal = document.getElementById('editUserModal');
		editModal.addEventListener('show.bs.modal', e => {
			const b = e.relatedTarget;
			document.getElementById('e_id').value = b.getAttribute('data-id');
			document.getElementById('e_name').value = b.getAttribute('data-name');
			document.getElementById('e_email').value = b.getAttribute('data-email');
			document.getElementById('e_role').value = b.getAttribute('data-role');
			document.getElementById('e_active').checked = b.getAttribute('data-active') === '1';
		});
		const resetModal = document.getElementById('resetPasswordModal');
		resetModal.addEventListener('show.bs.modal', e => {
			document.getElementById('r_id').value = e.relatedTarget.getAttribute('data-id');
		});
	</script>
</body>
</html>
