<?php
require_once '../includes/functions.php';

// Require login
require_login();

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

// Get user's workout plans
$workout_plans = get_user_workout_plans($user_id);

// Get recent progress
$recent_progress = get_user_progress($user_id, 5);

// Get user's challenges
$user_challenges = get_user_challenges($user_id);

// Get recent notifications
$notifications = get_user_notifications($user_id, 5);
$unread_count = get_unread_notification_count($user_id);

// Get recent community posts
$recent_posts = get_community_posts(3, 0);

// Get active challenges
$active_challenges = get_active_challenges();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GymFit Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .progress-ring {
            width: 80px;
            height: 80px;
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
                        <a class="nav-link active" href="dashboard.php">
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
                        <a class="nav-link" href="community.php">
                            <i class="fas fa-users me-2"></i>Community
                        </a>
                        <a class="nav-link" href="challenges.php">
                            <i class="fas fa-trophy me-2"></i>Challenges
                        </a>
                        <a class="nav-link position-relative" href="notifications.php">
                            <i class="fas fa-bell me-2"></i>Notifications
                            <?php if ($unread_count > 0): ?>
                                <span class="notification-badge"><?= $unread_count ?></span>
                            <?php endif; ?>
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
                            <h2 class="mb-1">Welcome back, <?= h($user['name']) ?>!</h2>
                            <p class="text-muted mb-0">Track your progress and stay motivated</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="workouts.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>New Workout
                            </a>
                            <a href="progress.php" class="btn btn-outline-primary">
                                <i class="fas fa-chart-line me-2"></i>Log Progress
                            </a>
                        </div>
                    </div>

                    <!-- Stats Cards -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-3">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Workout Plans</h6>
                                            <h3 class="mb-0"><?= count($workout_plans) ?></h3>
                                        </div>
                                        <i class="fas fa-dumbbell fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Active Challenges</h6>
                                            <h3 class="mb-0"><?= count($user_challenges) ?></h3>
                                        </div>
                                        <i class="fas fa-trophy fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">This Week</h6>
                                            <h3 class="mb-0"><?= count(array_filter($recent_progress, function($p) { 
                                                return strtotime($p['date']) >= strtotime('-7 days'); 
                                            })) ?></h3>
                                        </div>
                                        <i class="fas fa-calendar-check fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Notifications</h6>
                                            <h3 class="mb-0"><?= $unread_count ?></h3>
                                        </div>
                                        <i class="fas fa-bell fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Recent Progress -->
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-line me-2"></i>Recent Progress
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_progress)): ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No progress logged yet.</p>
                                            <a href="progress.php" class="btn btn-primary">
                                                <i class="fas fa-plus me-2"></i>Log Your First Workout
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>Workout</th>
                                                        <th>Exercise</th>
                                                        <th>Sets/Reps</th>
                                                        <th>Weight</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recent_progress as $progress): ?>
                                                        <tr>
                                                            <td><?= format_date($progress['date']) ?></td>
                                                            <td><?= h($progress['workout_name'] ?: 'Custom') ?></td>
                                                            <td><?= h($progress['exercise_name'] ?: 'General') ?></td>
                                                            <td><?= $progress['sets'] ?>x<?= $progress['reps'] ?></td>
                                                            <td><?= $progress['weight'] ? $progress['weight'] . ' kg' : '-' ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="text-center">
                                            <a href="progress.php" class="btn btn-outline-primary">
                                                View All Progress
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions & Notifications -->
                        <div class="col-lg-4">
                            <!-- Quick Actions -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-bolt me-2"></i>Quick Actions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="workouts.php" class="btn btn-outline-primary">
                                            <i class="fas fa-dumbbell me-2"></i>Start Workout
                                        </a>
                                        <a href="measurements.php" class="btn btn-outline-success">
                                            <i class="fas fa-ruler me-2"></i>Log Measurements
                                        </a>
                                        <a href="community.php" class="btn btn-outline-info">
                                            <i class="fas fa-comments me-2"></i>Community Post
                                        </a>
                                        <a href="challenges.php" class="btn btn-outline-warning">
                                            <i class="fas fa-trophy me-2"></i>Join Challenge
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Recent Notifications -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-bell me-2"></i>Recent Notifications
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($notifications)): ?>
                                        <p class="text-muted text-center mb-0">No notifications yet.</p>
                                    <?php else: ?>
                                        <?php foreach ($notifications as $notification): ?>
                                            <div class="d-flex align-items-start mb-3">
                                                <div class="flex-shrink-0">
                                                    <i class="fas fa-<?= $notification['type'] === 'workout_reminder' ? 'dumbbell' : 
                                                                      ($notification['type'] === 'challenge_invite' ? 'trophy' : 'info-circle') ?> 
                                                           text-primary"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-1"><?= h($notification['title']) ?></h6>
                                                    <p class="mb-1 small"><?= h($notification['message']) ?></p>
                                                    <small class="text-muted"><?= format_datetime($notification['created_at']) ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="text-center">
                                            <a href="notifications.php" class="btn btn-sm btn-outline-primary">
                                                View All
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Active Challenges -->
                    <?php if (!empty($user_challenges)): ?>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-trophy me-2"></i>Your Active Challenges
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <?php foreach ($user_challenges as $challenge): ?>
                                                <div class="col-md-6">
                                                    <div class="border rounded p-3">
                                                        <h6><?= h($challenge['title']) ?></h6>
                                                        <p class="small text-muted mb-2"><?= h($challenge['description']) ?></p>
                                                        <div class="progress mb-2" style="height: 8px;">
                                                            <?php 
                                                            $progress_percent = $challenge['target_value'] > 0 ? 
                                                                min(100, ($challenge['current_progress'] / $challenge['target_value']) * 100) : 0;
                                                            ?>
                                                            <div class="progress-bar" style="width: <?= $progress_percent ?>%"></div>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                <?= $challenge['current_progress'] ?>/<?= $challenge['target_value'] ?> <?= $challenge['target_unit'] ?>
                                                            </small>
                                                            <small class="text-muted">
                                                                Ends <?= format_date($challenge['end_date']) ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Real-time updates (polling every 30 seconds)
        setInterval(function() {
            // Update notification count
            fetch('api/notifications_count.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.querySelector('.notification-badge');
                    if (data.count > 0) {
                        if (badge) {
                            badge.textContent = data.count;
                        } else {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'notification-badge';
                            newBadge.textContent = data.count;
                            document.querySelector('.nav-link[href="notifications.php"]').appendChild(newBadge);
                        }
                    } else if (badge) {
                        badge.remove();
                    }
                })
                .catch(error => console.error('Error updating notifications:', error));
        }, 30000);
    </script>
</body>
</html>
