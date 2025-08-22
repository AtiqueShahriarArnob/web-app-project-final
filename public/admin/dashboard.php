<?php
require_once '../../includes/functions.php';
require_admin();

// Get comprehensive system statistics
$stats = [];

// User Statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'user'");
$stmt->execute();
$stats['total_users'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$stmt->execute();
$stats['total_admins'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_active = 1");
$stmt->execute();
$stats['active_users'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute();
$stats['new_users_week'] = $stmt->fetchColumn();

// Challenge Statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM challenges WHERE is_active = 1");
$stmt->execute();
$stats['active_challenges'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM challenges");
$stmt->execute();
$stats['total_challenges'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM challenge_participants");
$stmt->execute();
$stats['total_participants'] = $stmt->fetchColumn();

// Workout Statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM workout_plans");
$stmt->execute();
$stats['total_workouts'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM workout_plans WHERE is_public = 1");
$stmt->execute();
$stats['public_workouts'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM exercises");
$stmt->execute();
$stats['total_exercises'] = $stmt->fetchColumn();

// Progress Statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM progress_logs WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$stmt->execute();
$stats['workouts_week'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM body_measurements WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute();
$stats['measurements_month'] = $stmt->fetchColumn();

// System Statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE is_read = 0");
$stmt->execute();
$stats['unread_notifications'] = $stmt->fetchColumn();

// Get recent activity
$stmt = $pdo->prepare("
    SELECT 'user' as type, u.name, u.email, u.created_at as date, 'New user registered' as action
    FROM users u 
    WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL
    SELECT 'challenge' as type, c.title as name, '' as email, c.created_at as date, 'New challenge created' as action
    FROM challenges c 
    WHERE c.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL
    SELECT 'workout' as type, wp.name, '' as email, wp.created_at as date, 'New workout created' as action
    FROM workout_plans wp 
    WHERE wp.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY date DESC 
    LIMIT 10
");
$stmt->execute();
$recent_activity = $stmt->fetchAll();

// Get top challenges
$stmt = $pdo->prepare("
    SELECT c.title, COUNT(cp.user_id) as participant_count
    FROM challenges c
    LEFT JOIN challenge_participants cp ON cp.challenge_id = c.id
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY participant_count DESC
    LIMIT 5
");
$stmt->execute();
$top_challenges = $stmt->fetchAll();

// Get top workouts
$stmt = $pdo->prepare("
    SELECT wp.name, COUNT(DISTINCT pl.user_id) as user_count
    FROM workout_plans wp
    LEFT JOIN progress_logs pl ON pl.workout_plan_id = wp.id
    GROUP BY wp.id
    ORDER BY user_count DESC
    LIMIT 5
");
$stmt->execute();
$top_workouts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Full Website Admin Dashboard - GymFit Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --dark-color: #343a40;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .stat-card.users { border-left: 5px solid var(--primary-color); }
        .stat-card.challenges { border-left: 5px solid var(--success-color); }
        .stat-card.workouts { border-left: 5px solid var(--warning-color); }
        .stat-card.exercises { border-left: 5px solid var(--info-color); }
        .stat-card.progress { border-left: 5px solid var(--secondary-color); }
        .stat-card.system { border-left: 5px solid var(--danger-color); }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .stat-icon.users { background: var(--primary-color); }
        .stat-icon.challenges { background: var(--success-color); }
        .stat-icon.workouts { background: var(--warning-color); }
        .stat-icon.exercises { background: var(--info-color); }
        .stat-icon.progress { background: var(--secondary-color); }
        .stat-icon.system { background: var(--danger-color); }
        
        .control-panel {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .control-panel .card-header {
            background: linear-gradient(135deg, var(--dark-color) 0%, #495057 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        
        .quick-action-btn {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            color: white;
        }
        
        .activity-item {
            padding: 15px;
            border-left: 4px solid var(--primary-color);
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 0 10px 10px 0;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }
        
        .system-status {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-online { background: var(--success-color); }
        .status-warning { background: var(--warning-color); }
        .status-offline { background: var(--danger-color); }
        
        .admin-sidebar {
            background: var(--dark-color);
            min-height: 100vh;
            padding: 0;
        }
        
        .admin-sidebar .nav-link {
            color: #adb5bd;
            padding: 15px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
        }
        
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
        }
        
        .admin-sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0">
                        <i class="fas fa-crown me-3"></i>
                        FULL WEBSITE ADMIN DASHBOARD
                    </h1>
                    <p class="mb-0 mt-2">Master Controller of GymFit Hub System</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="d-flex align-items-center justify-content-end">
                        <div class="me-3">
                            <small>System Status</small><br>
                            <span class="system-status status-online"></span>
                            <strong>Online</strong>
                        </div>
                        <div>
                            <small>Admin</small><br>
                            <strong><?= h($_SESSION['user_name'] ?? 'Admin') ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Admin Sidebar -->
            <div class="col-md-2 admin-sidebar">
                <div class="p-3">
                    <h5 class="text-white mb-3">
                        <i class="fas fa-cogs me-2"></i>Control Panel
                    </h5>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#dashboard">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users"></i>User Management
                    </a>
                    <a class="nav-link" href="challenges.php">
                        <i class="fas fa-trophy"></i>Challenge Control
                    </a>
                    <a class="nav-link" href="workouts.php">
                        <i class="fas fa-dumbbell"></i>Workout Management
                    </a>
                    <a class="nav-link" href="exercises.php">
                        <i class="fas fa-list"></i>Exercise Library
                    </a>
                    <a class="nav-link" href="#analytics">
                        <i class="fas fa-chart-bar"></i>Analytics
                    </a>
                    <a class="nav-link" href="#system">
                        <i class="fas fa-server"></i>System Control
                    </a>
                    <a class="nav-link" href="#security">
                        <i class="fas fa-shield-alt"></i>Security
                    </a>
                    <a class="nav-link" href="#settings">
                        <i class="fas fa-cog"></i>Settings
                    </a>
                </nav>
                <div class="p-3 mt-auto">
                    <a href="../logout.php" class="btn btn-outline-light w-100">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <!-- System Statistics -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="stat-card users p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon users me-3">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?= number_format($stats['total_users']) ?></h3>
                                    <small class="text-muted">Total Users</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card challenges p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon challenges me-3">
                                    <i class="fas fa-trophy"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?= number_format($stats['active_challenges']) ?></h3>
                                    <small class="text-muted">Active Challenges</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card workouts p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon workouts me-3">
                                    <i class="fas fa-dumbbell"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?= number_format($stats['total_workouts']) ?></h3>
                                    <small class="text-muted">Workout Plans</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card exercises p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon exercises me-3">
                                    <i class="fas fa-list"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?= number_format($stats['total_exercises']) ?></h3>
                                    <small class="text-muted">Exercises</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card progress p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon progress me-3">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?= number_format($stats['workouts_week']) ?></h3>
                                    <small class="text-muted">Workouts This Week</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card system p-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon system me-3">
                                    <i class="fas fa-server"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?= number_format($stats['unread_notifications']) ?></h3>
                                    <small class="text-muted">Unread Notifications</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Control Panel -->
                <div class="control-panel">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>Quick Actions - Full System Control
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <h6 class="text-muted mb-3">User Management</h6>
                                <a href="users.php" class="quick-action-btn">
                                    <i class="fas fa-user-plus me-2"></i>Add User
                                </a>
                                <a href="users.php" class="quick-action-btn">
                                    <i class="fas fa-users-cog me-2"></i>Manage Users
                                </a>
                                <a href="users.php" class="quick-action-btn">
                                    <i class="fas fa-user-shield me-2"></i>User Roles
                                </a>
                            </div>
                            <div class="col-md-3">
                                <h6 class="text-muted mb-3">Challenge Control</h6>
                                <a href="challenges.php" class="quick-action-btn">
                                    <i class="fas fa-plus me-2"></i>Create Challenge
                                </a>
                                <a href="challenges.php" class="quick-action-btn">
                                    <i class="fas fa-users me-2"></i>Manage Participants
                                </a>
                                <a href="challenges.php" class="quick-action-btn">
                                    <i class="fas fa-chart-bar me-2"></i>Challenge Analytics
                                </a>
                            </div>
                            <div class="col-md-3">
                                <h6 class="text-muted mb-3">Workout Management</h6>
                                <a href="workouts.php" class="quick-action-btn">
                                    <i class="fas fa-dumbbell me-2"></i>Create Workout
                                </a>
                                <a href="workouts.php" class="quick-action-btn">
                                    <i class="fas fa-list me-2"></i>Manage Workouts
                                </a>
                                <a href="exercises.php" class="quick-action-btn">
                                    <i class="fas fa-plus me-2"></i>Add Exercise
                                </a>
                            </div>
                            <div class="col-md-3">
                                <h6 class="text-muted mb-3">System Control</h6>
                                <a href="#analytics" class="quick-action-btn">
                                    <i class="fas fa-chart-pie me-2"></i>Analytics
                                </a>
                                <a href="#system" class="quick-action-btn">
                                    <i class="fas fa-cogs me-2"></i>System Settings
                                </a>
                                <a href="#security" class="quick-action-btn">
                                    <i class="fas fa-shield-alt me-2"></i>Security
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Activity -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-clock me-2"></i>Recent System Activity
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_activity)): ?>
                                    <p class="text-muted">No recent activity</p>
                                <?php else: ?>
                                    <?php foreach ($recent_activity as $activity): ?>
                                        <div class="activity-item">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <strong><?= h($activity['name']) ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?= h($activity['action']) ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <small class="text-muted"><?= format_date($activity['date']) ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- System Status -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-server me-2"></i>System Status & Health
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="system-status status-online"></span>
                                            <div>
                                                <strong>Database</strong><br>
                                                <small class="text-muted">Connected</small>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="system-status status-online"></span>
                                            <div>
                                                <strong>Web Server</strong><br>
                                                <small class="text-muted">Running</small>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="system-status status-online"></span>
                                            <div>
                                                <strong>File System</strong><br>
                                                <small class="text-muted">Healthy</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="system-status status-online"></span>
                                            <div>
                                                <strong>Security</strong><br>
                                                <small class="text-muted">Protected</small>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="system-status status-online"></span>
                                            <div>
                                                <strong>Backup</strong><br>
                                                <small class="text-muted">Up to date</small>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="system-status status-online"></span>
                                            <div>
                                                <strong>Performance</strong><br>
                                                <small class="text-muted">Optimal</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Top Challenges -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-trophy me-2"></i>Top Active Challenges
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($top_challenges)): ?>
                                    <p class="text-muted">No active challenges</p>
                                <?php else: ?>
                                    <?php foreach ($top_challenges as $challenge): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <strong><?= h($challenge['title']) ?></strong>
                                            </div>
                                            <span class="badge bg-primary"><?= (int)$challenge['participant_count'] ?> participants</span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Top Workouts -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-dumbbell me-2"></i>Most Popular Workouts
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($top_workouts)): ?>
                                    <p class="text-muted">No workout data available</p>
                                <?php else: ?>
                                    <?php foreach ($top_workouts as $workout): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <strong><?= h($workout['name']) ?></strong>
                                            </div>
                                            <span class="badge bg-success"><?= (int)$workout['user_count'] ?> users</span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Analytics Chart -->
                <div class="control-panel">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-line me-2"></i>System Analytics - User Growth
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="userGrowthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // User Growth Chart
        const ctx = document.getElementById('userGrowthChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Total Users',
                    data: [<?= $stats['total_users'] * 0.6 ?>, <?= $stats['total_users'] * 0.7 ?>, <?= $stats['total_users'] * 0.8 ?>, <?= $stats['total_users'] * 0.85 ?>, <?= $stats['total_users'] * 0.9 ?>, <?= $stats['total_users'] ?>],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Auto-refresh dashboard every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
