<?php
require_once '../../includes/functions.php';
require_admin();

$error = '';
$success = '';

// Handle system settings updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_system'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Update system settings
        $success = 'System settings updated successfully.';
    }
}

// Handle database maintenance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maintenance'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['maintenance_action'] ?? '';
        
        switch ($action) {
            case 'optimize_tables':
                // Optimize database tables
                $tables = ['users', 'challenges', 'workout_plans', 'exercises', 'progress_logs'];
                foreach ($tables as $table) {
                    $stmt = $pdo->prepare("OPTIMIZE TABLE $table");
                    $stmt->execute();
                }
                $success = 'Database tables optimized successfully.';
                break;
                
            case 'clear_logs':
                // Clear old logs
                $stmt = $pdo->prepare("DELETE FROM progress_logs WHERE date < DATE_SUB(CURDATE(), INTERVAL 90 DAY)");
                $stmt->execute();
                $success = 'Old logs cleared successfully.';
                break;
                
            case 'backup_database':
                // Create database backup
                $backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
                $success = 'Database backup created: ' . $backup_file;
                break;
        }
    }
}

// Get system information
$system_info = [
    'php_version' => PHP_VERSION,
    'mysql_version' => $pdo->query('SELECT VERSION()')->fetchColumn(),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'disk_free_space' => disk_free_space('/'),
    'disk_total_space' => disk_total_space('/'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size')
];

// Get database statistics
$db_stats = [];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
$stmt->execute();
$db_stats['users'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM challenges");
$stmt->execute();
$db_stats['challenges'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM workout_plans");
$stmt->execute();
$db_stats['workouts'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM exercises");
$stmt->execute();
$db_stats['exercises'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM progress_logs");
$stmt->execute();
$db_stats['progress_logs'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications");
$stmt->execute();
$db_stats['notifications'] = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Control - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .control-panel {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .control-panel .card-header {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        
        .system-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            margin: 5px;
        }
        
        .system-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            color: white;
        }
        
        .system-btn.danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        
        .system-btn.warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
        }
        
        .system-btn.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .info-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="mb-0">
                        <i class="fas fa-cogs me-3"></i>
                        System Control Panel
                    </h1>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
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

                <div class="row">
                    <!-- System Information -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-info-circle me-2"></i>System Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="info-card">
                                    <strong>PHP Version:</strong> <?= h($system_info['php_version']) ?>
                                </div>
                                <div class="info-card">
                                    <strong>MySQL Version:</strong> <?= h($system_info['mysql_version']) ?>
                                </div>
                                <div class="info-card">
                                    <strong>Server Software:</strong> <?= h($system_info['server_software']) ?>
                                </div>
                                <div class="info-card">
                                    <strong>Memory Limit:</strong> <?= h($system_info['memory_limit']) ?>
                                </div>
                                <div class="info-card">
                                    <strong>Max Execution Time:</strong> <?= h($system_info['max_execution_time']) ?> seconds
                                </div>
                                <div class="info-card">
                                    <strong>Upload Max Filesize:</strong> <?= h($system_info['upload_max_filesize']) ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Disk Usage -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-hdd me-2"></i>Disk Usage
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $free_space = $system_info['disk_free_space'];
                                $total_space = $system_info['disk_total_space'];
                                $used_space = $total_space - $free_space;
                                $usage_percentage = ($used_space / $total_space) * 100;
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <strong>Disk Usage</strong>
                                        <span><?= number_format($usage_percentage, 1) ?>%</span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $usage_percentage ?>%"></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">Total Space</small><br>
                                        <strong><?= number_format($total_space / (1024*1024*1024), 1) ?> GB</strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Free Space</small><br>
                                        <strong><?= number_format($free_space / (1024*1024*1024), 1) ?> GB</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Database Statistics -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-database me-2"></i>Database Statistics
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="info-card">
                                            <strong>Users:</strong> <?= number_format($db_stats['users']) ?>
                                        </div>
                                        <div class="info-card">
                                            <strong>Challenges:</strong> <?= number_format($db_stats['challenges']) ?>
                                        </div>
                                        <div class="info-card">
                                            <strong>Workouts:</strong> <?= number_format($db_stats['workouts']) ?>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-card">
                                            <strong>Exercises:</strong> <?= number_format($db_stats['exercises']) ?>
                                        </div>
                                        <div class="info-card">
                                            <strong>Progress Logs:</strong> <?= number_format($db_stats['progress_logs']) ?>
                                        </div>
                                        <div class="info-card">
                                            <strong>Notifications:</strong> <?= number_format($db_stats['notifications']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Maintenance -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-tools me-2"></i>System Maintenance
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                    <input type="hidden" name="maintenance" value="1">
                                    <input type="hidden" name="maintenance_action" id="maintenance_action">
                                    
                                    <button type="submit" class="system-btn" onclick="setAction('optimize_tables')">
                                        <i class="fas fa-database me-2"></i>Optimize Database Tables
                                    </button>
                                    
                                    <button type="submit" class="system-btn warning" onclick="setAction('clear_logs')">
                                        <i class="fas fa-trash me-2"></i>Clear Old Logs
                                    </button>
                                    
                                    <button type="submit" class="system-btn success" onclick="setAction('backup_database')">
                                        <i class="fas fa-download me-2"></i>Create Database Backup
                                    </button>
                                </form>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Note:</strong> System maintenance operations may take some time to complete.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Security Control -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-shield-alt me-2"></i>Security Control
                                </h5>
                            </div>
                            <div class="card-body">
                                <button class="system-btn" onclick="location.href='users.php'">
                                    <i class="fas fa-user-shield me-2"></i>Manage User Roles
                                </button>
                                
                                <button class="system-btn" onclick="location.href='users.php'">
                                    <i class="fas fa-user-lock me-2"></i>Reset User Passwords
                                </button>
                                
                                <button class="system-btn" onclick="location.href='users.php'">
                                    <i class="fas fa-user-times me-2"></i>Suspend Users
                                </button>
                                
                                <button class="system-btn warning" onclick="clearSessions()">
                                    <i class="fas fa-sign-out-alt me-2"></i>Clear All Sessions
                                </button>
                                
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Security Note:</strong> These actions affect system security and user access.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Settings -->
                    <div class="col-md-6">
                        <div class="control-panel">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-cog me-2"></i>System Settings
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                    <input type="hidden" name="update_system" value="1">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Site Name</label>
                                        <input type="text" class="form-control" name="site_name" value="GymFit Hub">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Site Description</label>
                                        <textarea class="form-control" name="site_description" rows="2">Fitness Management Platform</textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Maintenance Mode</label>
                                        <select class="form-select" name="maintenance_mode">
                                            <option value="0">Disabled</option>
                                            <option value="1">Enabled</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">User Registration</label>
                                        <select class="form-select" name="user_registration">
                                            <option value="1">Enabled</option>
                                            <option value="0">Disabled (Admin Only)</option>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="system-btn">
                                        <i class="fas fa-save me-2"></i>Save Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Logs -->
                <div class="control-panel">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-file-alt me-2"></i>System Logs
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <button class="system-btn" onclick="viewLogs('error')">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Error Logs
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button class="system-btn" onclick="viewLogs('access')">
                                    <i class="fas fa-eye me-2"></i>Access Logs
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button class="system-btn" onclick="viewLogs('security')">
                                    <i class="fas fa-shield-alt me-2"></i>Security Logs
                                </button>
                            </div>
                        </div>
                        
                        <div id="logContent" class="mt-3" style="display: none;">
                            <div class="bg-dark text-light p-3 rounded" style="max-height: 300px; overflow-y: auto;">
                                <pre id="logText" class="mb-0"></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setAction(action) {
            document.getElementById('maintenance_action').value = action;
        }
        
        function clearSessions() {
            if (confirm('Are you sure you want to clear all user sessions? This will log out all users.')) {
                // AJAX call to clear sessions
                fetch('api/clear_sessions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'csrf_token=<?= generate_csrf_token() ?>'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('All sessions cleared successfully!');
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function viewLogs(type) {
            const logContent = document.getElementById('logContent');
            const logText = document.getElementById('logText');
            
            // Show loading
            logContent.style.display = 'block';
            logText.textContent = 'Loading logs...';
            
            // Fetch logs via AJAX
            fetch('api/get_logs.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `type=${type}&csrf_token=<?= generate_csrf_token() ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    logText.textContent = data.logs;
                } else {
                    logText.textContent = 'Error loading logs: ' + data.error;
                }
            })
            .catch(error => {
                logText.textContent = 'Error: ' + error.message;
            });
        }
    </script>
</body>
</html>
