<?php
require_once '../../includes/functions.php';
require_admin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
		$error = 'Invalid request. Please try again.';
	} else {
		if (isset($_POST['delete_message'])) {
			$id = (int)$_POST['message_id'];
			$stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = ?');
			$stmt->execute([$id]);
			$success = 'Message deleted.';
		}
	}
}

$stmt = $pdo->prepare('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 200');
$stmt->execute();
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin - Messages</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container">
			<a class="navbar-brand" href="index.php"><i class="fas fa-dumbbell me-2"></i>GymFit Hub Admin</a>
			<div class="collapse navbar-collapse">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
					<li class="nav-item"><a class="nav-link" href="users.php">Users</a></li>
					<li class="nav-item"><a class="nav-link" href="challenges.php">Challenges</a></li>
					<li class="nav-item"><a class="nav-link" href="community.php">Community</a></li>
					<li class="nav-item"><a class="nav-link active" href="messages.php">Messages</a></li>
					<li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<h2 class="mb-3"><i class="fas fa-envelope me-2"></i>Contact Messages</h2>
		<?php if ($error): ?>
			<div class="alert alert-danger" role="alert"><?= h($error) ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="alert alert-success" role="alert"><?= h($success) ?></div>
		<?php endif; ?>

		<div class="card">
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-hover align-middle">
						<thead>
							<tr>
								<th>Name</th>
								<th>Email</th>
								<th>Subject</th>
								<th>Message</th>
								<th>Received</th>
								<th class="text-end">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($messages as $m): ?>
								<tr>
									<td><?= h($m['name']) ?></td>
									<td><?= h($m['email']) ?></td>
									<td><?= h($m['subject']) ?></td>
									<td><?= nl2br(h($m['message'])) ?></td>
									<td><?= format_datetime($m['created_at']) ?></td>
									<td class="text-end">
										<form method="POST" style="display:inline;" onsubmit="return confirm('Delete this message?');">
											<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
											<input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
											<button class="btn btn-sm btn-outline-danger" name="delete_message" type="submit">Delete</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
