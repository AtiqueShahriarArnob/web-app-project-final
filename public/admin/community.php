<?php
require_once '../../includes/functions.php';
require_admin();

$error = '';
$success = '';

// Actions: approve/unapprove post, delete post, delete comment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
		$error = 'Invalid request. Please try again.';
	} else {
		if (isset($_POST['approve_post'])) {
			$id = (int)$_POST['post_id'];
			$stmt = $pdo->prepare('UPDATE community_posts SET is_approved = 1 WHERE id = ?');
			$stmt->execute([$id]);
			$success = 'Post approved.';
		}
		if (isset($_POST['unapprove_post'])) {
			$id = (int)$_POST['post_id'];
			$stmt = $pdo->prepare('UPDATE community_posts SET is_approved = 0 WHERE id = ?');
			$stmt->execute([$id]);
			$success = 'Post unapproved.';
		}
		if (isset($_POST['delete_post'])) {
			$id = (int)$_POST['post_id'];
			$stmt = $pdo->prepare('DELETE FROM community_posts WHERE id = ?');
			$stmt->execute([$id]);
			$success = 'Post deleted.';
		}
		if (isset($_POST['delete_comment'])) {
			$id = (int)$_POST['comment_id'];
			$stmt = $pdo->prepare('DELETE FROM post_comments WHERE id = ?');
			$stmt->execute([$id]);
			$success = 'Comment deleted.';
		}
	}
}

// List posts with counts
$stmt = $pdo->prepare("SELECT cp.*, u.name AS author_name,
	(SELECT COUNT(*) FROM post_comments pc WHERE pc.post_id = cp.id) AS comments_count
	FROM community_posts cp
	LEFT JOIN users u ON u.id = cp.user_id
	ORDER BY cp.created_at DESC LIMIT 100");
$stmt->execute();
$posts = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin - Community</title>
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
					<li class="nav-item"><a class="nav-link active" href="community.php">Community</a></li>
					<li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container py-4">
		<h2 class="mb-3"><i class="fas fa-comments me-2"></i>Moderate Community</h2>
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
								<th>Title</th>
								<th>Author</th>
								<th>Approved</th>
								<th>Comments</th>
								<th>Created</th>
								<th class="text-end">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($posts as $p): ?>
								<tr>
									<td><?= h($p['title']) ?></td>
									<td><?= h($p['author_name']) ?></td>
									<td><?= $p['is_approved'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
									<td><?= (int)$p['comments_count'] ?></td>
									<td><?= format_datetime($p['created_at']) ?></td>
									<td class="text-end">
										<form method="POST" style="display:inline;">
											<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
											<input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
											<?php if ($p['is_approved']): ?>
												<button class="btn btn-sm btn-outline-warning" name="unapprove_post" type="submit">Unapprove</button>
											<?php else: ?>
												<button class="btn btn-sm btn-outline-primary" name="approve_post" type="submit">Approve</button>
											<?php endif; ?>
										</form>
										<form method="POST" style="display:inline;" onsubmit="return confirm('Delete this post?');">
											<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
											<input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
											<button class="btn btn-sm btn-outline-danger" name="delete_post" type="submit">Delete</button>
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
