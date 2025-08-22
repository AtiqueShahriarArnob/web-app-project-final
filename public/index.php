<?php
require_once '../includes/functions.php';

// Get public workout plans for display
$public_workouts = get_public_workout_plans();

// Get recent community posts
$recent_posts = get_community_posts(6, 0);

// Get active challenges
$active_challenges = get_active_challenges();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GymFit Hub - Your Fitness Journey Starts Here</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0;
        }
        .feature-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .workout-card {
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .workout-card:hover {
            transform: translateY(-3px);
        }
        .post-card {
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .challenge-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ff6b6b;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-dumbbell me-2"></i>GymFit Hub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#workouts">Workouts</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#community">Community</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#challenges">Challenges</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <div class="navbar-nav">
                    <?php if (is_logged_in()): ?>
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-user me-1"></i>Dashboard
                        </a>
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    <?php else: ?>
                        <a class="nav-link" href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                        <a class="nav-link" href="register.php">
                            <i class="fas fa-user-plus me-1"></i>Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-4">Transform Your Fitness Journey</h1>
            <p class="lead mb-4">Track workouts, join challenges, and connect with a community of fitness enthusiasts</p>
            <?php if (!is_logged_in()): ?>
                <div class="d-flex justify-content-center gap-3">
                    <a href="register.php" class="btn btn-light btn-lg px-4">
                        <i class="fas fa-user-plus me-2"></i>Get Started
                    </a>
                    <a href="login.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </div>
            <?php else: ?>
                <a href="dashboard.php" class="btn btn-light btn-lg px-4">
                    <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose GymFit Hub?</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-dumbbell fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Personalized Workouts</h5>
                            <p class="card-text">Create and track your custom workout plans with detailed exercise logging and progress tracking.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Community Support</h5>
                            <p class="card-text">Connect with fellow fitness enthusiasts, share progress, and get motivated by the community.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-trophy fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Challenges & Goals</h5>
                            <p class="card-text">Join fitness challenges, set goals, and track your progress with detailed analytics and charts.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Public Workouts Section -->
    <section id="workouts" class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Featured Workout Plans</h2>
            <div class="row g-4">
                <?php foreach ($public_workouts as $workout): ?>
                    <div class="col-md-4">
                        <div class="card workout-card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?= h($workout['name']) ?></h5>
                                <p class="card-text text-muted"><?= h($workout['description']) ?></p>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge bg-<?= $workout['difficulty'] === 'beginner' ? 'success' : ($workout['difficulty'] === 'intermediate' ? 'warning' : 'danger') ?>">
                                        <?= ucfirst($workout['difficulty']) ?>
                                    </span>
                                    <small class="text-muted">
                                        <i class="fas fa-dumbbell me-1"></i><?= $workout['exercise_count'] ?> exercises
                                    </small>
                                </div>
                                <small class="text-muted">Created by <?= h($workout['creator_name']) ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (is_logged_in()): ?>
                <div class="text-center mt-4">
                    <a href="workouts.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Create Your Own Workout
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Community Section -->
    <section id="community" class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Community Highlights</h2>
            <div class="row g-4">
                <?php foreach ($recent_posts as $post): ?>
                    <div class="col-md-6">
                        <div class="card post-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <img src="<?= $post['profile_picture'] ?: 'https://via.placeholder.com/40' ?>" 
                                             class="rounded-circle" width="40" height="40" alt="Profile">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-0"><?= h($post['author_name']) ?></h6>
                                        <small class="text-muted"><?= format_datetime($post['created_at']) ?></small>
                                    </div>
                                    <span class="badge bg-<?= $post['post_type'] === 'progress' ? 'success' : ($post['post_type'] === 'motivation' ? 'warning' : 'primary') ?>">
                                        <?= ucfirst($post['post_type']) ?>
                                    </span>
                                </div>
                                <h6 class="card-title"><?= h($post['title']) ?></h6>
                                <p class="card-text"><?= h(substr($post['content'], 0, 150)) ?>...</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-heart me-1"></i><?= $post['likes_count'] ?> likes
                                        <i class="fas fa-comment ms-3 me-1"></i><?= $post['comments_count'] ?> comments
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (is_logged_in()): ?>
                <div class="text-center mt-4">
                    <a href="community.php" class="btn btn-primary">
                        <i class="fas fa-comments me-2"></i>Join the Discussion
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Challenges Section -->
    <section id="challenges" class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Active Challenges</h2>
            <div class="row g-4">
                <?php foreach ($active_challenges as $challenge): ?>
                    <div class="col-md-6">
                        <div class="card h-100 position-relative">
                            <div class="challenge-badge">
                                <?= $challenge['participant_count'] ?> participants
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?= h($challenge['title']) ?></h5>
                                <p class="card-text"><?= h($challenge['description']) ?></p>
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <small class="text-muted">Duration</small><br>
                                        <strong><?= $challenge['duration_days'] ?> days</strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Target</small><br>
                                        <strong><?= $challenge['target_value'] ?> <?= $challenge['target_unit'] ?></strong>
                                    </div>
                                </div>
                                <div class="progress mb-3" style="height: 8px;">
                                    <?php 
                                    $days_elapsed = max(1, (strtotime($challenge['end_date']) - strtotime($challenge['start_date'])) / (60 * 60 * 24));
                                    $progress_percent = min(100, ($days_elapsed / $challenge['duration_days']) * 100);
                                    ?>
                                    <div class="progress-bar" style="width: <?= $progress_percent ?>%"></div>
                                </div>
                                <small class="text-muted">
                                    Ends <?= format_date($challenge['end_date']) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (is_logged_in()): ?>
                <div class="text-center mt-4">
                    <a href="challenges.php" class="btn btn-primary">
                        <i class="fas fa-trophy me-2"></i>View All Challenges
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-dumbbell me-2"></i>GymFit Hub</h5>
                    <p class="mb-0">Transform your fitness journey with our comprehensive platform.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; 2024 GymFit Hub. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
