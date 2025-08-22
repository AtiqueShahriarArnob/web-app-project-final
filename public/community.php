<?php
require_once '../includes/functions.php';

// Require login
require_login();

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

$error = '';
$success = '';

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $post_type = $_POST['post_type'];

        if (empty($title) || empty($content)) {
            $error = 'Title and content are required.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO community_posts (user_id, title, content, post_type)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $title, $content, $post_type]);
                
                $success = 'Post created successfully! It will be visible once approved.';
            } catch (Exception $e) {
                log_error('Post creation failed', ['error' => $e->getMessage()]);
                $error = 'Failed to create post. Please try again.';
            }
        }
    }
}

// Handle comment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $post_id = (int)$_POST['post_id'];
        $content = trim($_POST['comment_content']);

        if (empty($content)) {
            $error = 'Comment content is required.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO post_comments (post_id, user_id, content)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$post_id, $user_id, $content]);
                
                // Update comment count
                $stmt = $pdo->prepare("
                    UPDATE community_posts 
                    SET comments_count = comments_count + 1 
                    WHERE id = ?
                ");
                $stmt->execute([$post_id]);
                
                $success = 'Comment added successfully!';
            } catch (Exception $e) {
                log_error('Comment creation failed', ['error' => $e->getMessage()]);
                $error = 'Failed to add comment. Please try again.';
            }
        }
    }
}

// Handle like/unlike
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $post_id = (int)$_POST['post_id'];
        
        try {
            if (has_user_liked_post($post_id, $user_id)) {
                unlike_post($post_id, $user_id);
                $success = 'Post unliked.';
            } else {
                like_post($post_id, $user_id);
                $success = 'Post liked!';
            }
        } catch (Exception $e) {
            log_error('Like toggle failed', ['error' => $e->getMessage()]);
            $error = 'Failed to update like. Please try again.';
        }
    }
}

// Get community posts with pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$posts = get_community_posts($limit, $offset);

// Get total posts count for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) FROM community_posts WHERE is_approved = 1");
$stmt->execute();
$total_posts = $stmt->fetchColumn();
$total_pages = ceil($total_posts / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community - GymFit Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: #2c3e50;
            min-height: 100vh;
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 0;
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            color: white;
        }
        .sidebar .nav-link.active {
            background: #3498db;
            color: white;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .card {
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        .post-card {
            transition: transform 0.3s ease;
        }
        .post-card:hover {
            transform: translateY(-2px);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        .like-btn {
            transition: all 0.3s ease;
        }
        .like-btn.liked {
            color: #e74c3c;
        }
        .comment-section {
            max-height: 300px;
            overflow-y: auto;
        }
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
                        <a class="nav-link" href="workouts.php">
                            <i class="fas fa-dumbbell me-2"></i>Workouts
                        </a>
                        <a class="nav-link" href="progress.php">
                            <i class="fas fa-chart-line me-2"></i>Progress
                        </a>
                        <a class="nav-link" href="measurements.php">
                            <i class="fas fa-ruler me-2"></i>Measurements
                        </a>
                        <a class="nav-link active" href="community.php">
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
                            <h2 class="mb-1">Community</h2>
                            <p class="text-muted mb-0">Connect with fellow fitness enthusiasts</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPostModal">
                            <i class="fas fa-plus me-2"></i>Create Post
                        </button>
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

                    <!-- Community Posts -->
                    <div class="row g-4">
                        <?php if (empty($posts)): ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                        <h5>No posts yet</h5>
                                        <p class="text-muted">Be the first to share your fitness journey!</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPostModal">
                                            <i class="fas fa-plus me-2"></i>Create First Post
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($posts as $post): ?>
                                <div class="col-12">
                                    <div class="card post-card">
                                        <div class="card-body">
                                            <!-- Post Header -->
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="flex-shrink-0">
                                                    <img src="<?= $post['profile_picture'] ?: 'https://via.placeholder.com/50' ?>" 
                                                         class="rounded-circle" width="50" height="50" alt="Profile">
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-0"><?= h($post['author_name']) ?></h6>
                                                    <small class="text-muted"><?= format_datetime($post['created_at']) ?></small>
                                                </div>
                                                <span class="badge bg-<?= $post['post_type'] === 'progress' ? 'success' : ($post['post_type'] === 'motivation' ? 'warning' : 'primary') ?>">
                                                    <?= ucfirst($post['post_type']) ?>
                                                </span>
                                            </div>

                                            <!-- Post Content -->
                                            <h5 class="card-title"><?= h($post['title']) ?></h5>
                                            <p class="card-text"><?= nl2br(h($post['content'])) ?></p>

                                            <!-- Post Actions -->
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <div class="d-flex gap-3">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                        <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                                        <button type="submit" name="toggle_like" class="btn btn-sm like-btn <?= has_user_liked_post($post['id'], $user_id) ? 'liked' : '' ?>">
                                                            <i class="fas fa-heart me-1"></i><?= $post['likes_count'] ?> Likes
                                                        </button>
                                                    </form>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="toggleComments(<?= $post['id'] ?>)">
                                                        <i class="fas fa-comment me-1"></i><?= $post['comments_count'] ?> Comments
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Comments Section -->
                                            <div id="comments-<?= $post['id'] ?>" class="comment-section" style="display: none;">
                                                <hr>
                                                <h6>Comments</h6>
                                                
                                                <!-- Add Comment -->
                                                <form method="POST" class="mb-3">
                                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                    <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" name="comment_content" placeholder="Add a comment..." required>
                                                        <button type="submit" name="add_comment" class="btn btn-primary">
                                                            <i class="fas fa-paper-plane"></i>
                                                        </button>
                                                    </div>
                                                </form>

                                                <!-- Comments List -->
                                                <div id="comments-list-<?= $post['id'] ?>">
                                                    <?php 
                                                    $comments = get_post_comments($post['id']);
                                                    foreach ($comments as $comment): 
                                                    ?>
                                                        <div class="d-flex mb-2">
                                                            <div class="flex-shrink-0">
                                                                <img src="<?= $comment['profile_picture'] ?: 'https://via.placeholder.com/32' ?>" 
                                                                     class="rounded-circle" width="32" height="32" alt="Profile">
                                                            </div>
                                                            <div class="flex-grow-1 ms-2">
                                                                <div class="bg-light rounded p-2">
                                                                    <h6 class="mb-1 small"><?= h($comment['author_name']) ?></h6>
                                                                    <p class="mb-1 small"><?= h($comment['content']) ?></p>
                                                                    <small class="text-muted"><?= format_datetime($comment['created_at']) ?></small>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Community posts pagination" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Post Modal -->
    <div class="modal fade" id="createPostModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Community Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Post Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>

                        <div class="mb-3">
                            <label for="post_type" class="form-label">Post Type</label>
                            <select class="form-select" id="post_type" name="post_type" required>
                                <option value="general">General Discussion</option>
                                <option value="progress">Progress Update</option>
                                <option value="motivation">Motivation</option>
                                <option value="question">Question</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Content</label>
                            <textarea class="form-control" id="content" name="content" rows="6" 
                                      placeholder="Share your fitness journey, ask questions, or motivate others..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_post" class="btn btn-primary">Create Post</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleComments(postId) {
            const commentsSection = document.getElementById('comments-' + postId);
            if (commentsSection.style.display === 'none') {
                commentsSection.style.display = 'block';
            } else {
                commentsSection.style.display = 'none';
            }
        }

        // Real-time updates for likes and comments (polling every 30 seconds)
        setInterval(function() {
            // This would typically fetch updated post data from the server
            // For now, we'll just refresh the page every 5 minutes
        }, 300000);
    </script>
</body>
</html>
