<?php
require_once __DIR__ . '/../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security headers
function set_security_headers() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Build absolute URL to the public directory regardless of subfolder depth
function public_url($path = '') {
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    $pos = strpos($scriptName, '/public/');
    if ($pos !== false) {
        $base = substr($scriptName, 0, $pos + strlen('/public/'));
    } else {
        // Fallback to script directory
        $base = rtrim(dirname($scriptName), '/\\') . '/';
    }
    return $base . ltrim($path, '/');
}

// HTML escape function
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// CSRF token functions
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Authentication functions
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && $_SESSION['user_role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . public_url('login.php'));
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        header('Location: ' . public_url('dashboard.php'));
        exit;
    }
}

// User functions
function get_user_by_id($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function get_user_by_email($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

// Admin: user management helpers
function admin_list_users($search = '', $limit = 50, $offset = 0) {
    global $pdo;
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = $pdo->prepare("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->execute([$like, $like, $limit, $offset]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->execute([$limit, $offset]);
    }
    return $stmt->fetchAll();
}

function admin_count_users($search = '') {
    global $pdo;
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE name LIKE ? OR email LIKE ?");
        $stmt->execute([$like, $like]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
        $stmt->execute();
    }
    return (int)$stmt->fetchColumn();
}

function admin_update_user_fields($user_id, array $fields) {
    global $pdo;
    if (empty($fields)) {
        return false;
    }
    $allowed = [
        'name', 'email', 'role', 'is_active', 'fitness_level', 'goals', 'height', 'weight', 'date_of_birth', 'bio', 'profile_picture'
    ];
    $setParts = [];
    $values = [];
    foreach ($fields as $key => $value) {
        if (in_array($key, $allowed, true)) {
            $setParts[] = "$key = ?";
            $values[] = $value;
        }
    }
    if (empty($setParts)) {
        return false;
    }
    $values[] = $user_id;
    $sql = 'UPDATE users SET ' . implode(', ', $setParts) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($values);
}

function admin_delete_user($user_id) {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    return $stmt->execute([$user_id]);
}

function admin_reset_user_password($user_id, $new_password_plain) {
    $hash = password_hash($new_password_plain, PASSWORD_DEFAULT);
    return update_user_password($user_id, $hash);
}

function admin_create_user($name, $email, $password_plain, $role = 'user', $is_active = 1) {
    global $pdo;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email address');
    }
    if (strlen($password_plain) < 6) {
        throw new InvalidArgumentException('Password must be at least 6 characters');
    }
    $role = $role === 'admin' ? 'admin' : 'user';
    $is_active = $is_active ? 1 : 0;

    // Check unique email
    $existing = get_user_by_email($email);
    if ($existing) {
        throw new RuntimeException('Email already exists');
    }

    $hash = password_hash($password_plain, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, $role, $is_active]);
    return (int)$pdo->lastInsertId();
}

/**
 * Update user profile fields. Only whitelisted fields will be updated.
 * $fields is an associative array like ['name' => '...', 'email' => '...']
 */
function update_user_profile($user_id, array $fields) {
    global $pdo;
    if (empty($fields)) {
        return false;
    }

    $allowed = [
        'name', 'email', 'fitness_level', 'goals', 'height', 'weight',
        'date_of_birth', 'bio', 'profile_picture'
    ];

    $set_parts = [];
    $values = [];
    foreach ($fields as $key => $value) {
        if (in_array($key, $allowed, true)) {
            $set_parts[] = "$key = ?";
            $values[] = $value;
        }
    }

    if (empty($set_parts)) {
        return false;
    }

    $values[] = $user_id;
    $sql = 'UPDATE users SET ' . implode(', ', $set_parts) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($values);
}

/**
 * Update a user's password hash
 */
function update_user_password($user_id, $password_hash) {
    global $pdo;
    $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    return $stmt->execute([$password_hash, $user_id]);
}

// Workout functions
function get_user_workout_plans($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT wp.*, COUNT(we.id) as exercise_count 
        FROM workout_plans wp 
        LEFT JOIN workout_exercises we ON wp.id = we.workout_plan_id 
        WHERE wp.user_id = ? 
        GROUP BY wp.id 
        ORDER BY wp.created_at DESC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function get_workout_plan_details($plan_id, $user_id = null) {
    global $pdo;
    $sql = "
        SELECT wp.*, u.name as creator_name,
               we.id as workout_exercise_id, we.sets, we.reps, we.weight, we.duration_minutes, we.rest_seconds, we.order_index,
               e.id as exercise_id, e.name as exercise_name, e.description as exercise_description, 
               e.muscle_group, e.equipment, e.difficulty as exercise_difficulty, e.instructions
        FROM workout_plans wp
        LEFT JOIN users u ON wp.user_id = u.id
        LEFT JOIN workout_exercises we ON wp.id = we.workout_plan_id
        LEFT JOIN exercises e ON we.exercise_id = e.id
        WHERE wp.id = ?
    ";
    
    if ($user_id) {
        $sql .= " AND (wp.user_id = ? OR wp.is_public = 1)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$plan_id, $user_id]);
    } else {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$plan_id]);
    }
    
    return $stmt->fetchAll();
}

function get_public_workout_plans() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT wp.*, u.name as creator_name, COUNT(we.id) as exercise_count 
        FROM workout_plans wp 
        LEFT JOIN users u ON wp.user_id = u.id
        LEFT JOIN workout_exercises we ON wp.id = we.workout_plan_id 
        WHERE wp.is_public = 1 
        GROUP BY wp.id 
        ORDER BY wp.created_at DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Progress functions
function log_progress($user_id, $workout_plan_id, $exercise_id, $date, $sets, $reps, $weight, $duration_minutes, $notes) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO progress_logs (user_id, workout_plan_id, exercise_id, date, sets, reps, weight, duration_minutes, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$user_id, $workout_plan_id, $exercise_id, $date, $sets, $reps, $weight, $duration_minutes, $notes]);
}

function get_user_progress($user_id, $limit = 50) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT pl.*, wp.name as workout_name, e.name as exercise_name
        FROM progress_logs pl
        LEFT JOIN workout_plans wp ON pl.workout_plan_id = wp.id
        LEFT JOIN exercises e ON pl.exercise_id = e.id
        WHERE pl.user_id = ?
        ORDER BY pl.date DESC, pl.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

function get_progress_chart_data($user_id, $exercise_id, $days = 30) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT DATE(pl.date) as date, 
               AVG(pl.weight) as avg_weight,
               MAX(pl.weight) as max_weight,
               SUM(pl.sets * pl.reps) as total_volume
        FROM progress_logs pl
        WHERE pl.user_id = ? AND pl.exercise_id = ? 
              AND pl.date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        GROUP BY DATE(pl.date)
        ORDER BY date
    ");
    $stmt->execute([$user_id, $exercise_id, $days]);
    return $stmt->fetchAll();
}

// Body measurements functions
function log_body_measurements($user_id, $date, $weight, $bmi, $body_fat_percentage, $chest_cm, $waist_cm, $hips_cm, $biceps_cm, $thighs_cm, $notes) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO body_measurements (user_id, date, weight, bmi, body_fat_percentage, chest_cm, waist_cm, hips_cm, biceps_cm, thighs_cm, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$user_id, $date, $weight, $bmi, $body_fat_percentage, $chest_cm, $waist_cm, $hips_cm, $biceps_cm, $thighs_cm, $notes]);
}

function get_user_measurements($user_id, $limit = 50) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM body_measurements 
        WHERE user_id = ? 
        ORDER BY date DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

function get_measurement_by_id($measurement_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM body_measurements WHERE id = ? AND user_id = ?");
    $stmt->execute([$measurement_id, $user_id]);
    return $stmt->fetch();
}

function update_body_measurement($measurement_id, $user_id, array $fields) {
    global $pdo;
    if (empty($fields)) {
        return false;
    }

    $allowed = [
        'date', 'weight', 'bmi', 'body_fat_percentage', 'chest_cm', 'waist_cm', 'hips_cm', 'biceps_cm', 'thighs_cm', 'notes'
    ];

    $setParts = [];
    $values = [];
    foreach ($fields as $key => $value) {
        if (in_array($key, $allowed, true)) {
            $setParts[] = "$key = ?";
            $values[] = $value;
        }
    }

    if (empty($setParts)) {
        return false;
    }

    $values[] = $measurement_id;
    $values[] = $user_id;
    $sql = 'UPDATE body_measurements SET ' . implode(', ', $setParts) . ' WHERE id = ? AND user_id = ?';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($values);
}

function delete_body_measurement($measurement_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM body_measurements WHERE id = ? AND user_id = ?');
    return $stmt->execute([$measurement_id, $user_id]);
}

// Community functions
function get_community_posts($limit = 20, $offset = 0) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT cp.*, u.name as author_name, u.profile_picture
        FROM community_posts cp
        LEFT JOIN users u ON cp.user_id = u.id
        WHERE cp.is_approved = 1
        ORDER BY cp.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    return $stmt->fetchAll();
}

function get_post_comments($post_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT pc.*, u.name as author_name, u.profile_picture
        FROM post_comments pc
        LEFT JOIN users u ON pc.user_id = u.id
        WHERE pc.post_id = ? AND pc.is_approved = 1
        ORDER BY pc.created_at ASC
    ");
    $stmt->execute([$post_id]);
    return $stmt->fetchAll();
}

function like_post($post_id, $user_id) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // Add like
        $stmt = $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->execute([$post_id, $user_id]);
        
        // Update post like count
        $stmt = $pdo->prepare("UPDATE community_posts SET likes_count = likes_count + 1 WHERE id = ?");
        $stmt->execute([$post_id]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function unlike_post($post_id, $user_id) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // Remove like
        $stmt = $pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post_id, $user_id]);
        
        // Update post like count
        $stmt = $pdo->prepare("UPDATE community_posts SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?");
        $stmt->execute([$post_id]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function has_user_liked_post($post_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$post_id, $user_id]);
    return $stmt->fetchColumn() > 0;
}

// Challenge functions
function get_active_challenges() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as creator_name, COUNT(cp.user_id) as participant_count
        FROM challenges c
        LEFT JOIN users u ON c.created_by = u.id
        LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
        WHERE c.is_active = 1 AND c.end_date >= CURDATE()
        GROUP BY c.id
        ORDER BY c.start_date ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function join_challenge($challenge_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO challenge_participants (challenge_id, user_id) VALUES (?, ?)");
    return $stmt->execute([$challenge_id, $user_id]);
}

function get_user_challenges($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, cp.current_progress, cp.completed, cp.joined_at
        FROM challenges c
        LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
        WHERE cp.user_id = ?
        ORDER BY c.end_date ASC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Challenge helpers
function get_challenge_by_id($challenge_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM challenges WHERE id = ?");
    $stmt->execute([$challenge_id]);
    return $stmt->fetch();
}

function get_challenge_participant($challenge_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM challenge_participants WHERE challenge_id = ? AND user_id = ?");
    $stmt->execute([$challenge_id, $user_id]);
    return $stmt->fetch();
}

function get_challenge_leaderboard($challenge_id, $limit = 10) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT u.id as user_id, u.name, u.profile_picture, cp.current_progress, cp.completed
                            FROM challenge_participants cp
                            JOIN users u ON u.id = cp.user_id
                            WHERE cp.challenge_id = ?
                            ORDER BY cp.completed DESC, cp.current_progress DESC, cp.joined_at ASC
                            LIMIT ?");
    $stmt->execute([$challenge_id, $limit]);
    return $stmt->fetchAll();
}

function add_challenge_progress($challenge_id, $user_id, $amount) {
    global $pdo;
    if ($amount <= 0) {
        return false;
    }
    try {
        $pdo->beginTransaction();
        // Lock participant row
        $stmt = $pdo->prepare("SELECT cp.*, c.target_value, c.target_unit, c.title FROM challenge_participants cp JOIN challenges c ON c.id = cp.challenge_id WHERE cp.challenge_id = ? AND cp.user_id = ? FOR UPDATE");
        $stmt->execute([$challenge_id, $user_id]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            return false;
        }
        $target = (float)$row['target_value'];
        $current = (float)$row['current_progress'];
        $new = $current + (float)$amount;
        $completed = $row['completed'] ? 1 : 0;
        if ($target > 0 && $new >= $target) {
            $new = $target;
            $completed = 1;
        }
        $stmt = $pdo->prepare("UPDATE challenge_participants SET current_progress = ?, completed = ? WHERE challenge_id = ? AND user_id = ?");
        $stmt->execute([$new, $completed, $challenge_id, $user_id]);
        if ($completed && !$row['completed']) {
            create_notification($user_id, 'Challenge Completed', 'You completed the challenge: ' . $row['title'], 'challenge_completed', $challenge_id);
        } else {
            create_notification($user_id, 'Progress Logged', 'Progress updated for challenge: ' . $row['title'], 'challenge_progress', $challenge_id);
        }
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function create_due_challenge_reminders($user_id) {
    global $pdo;
    // Create one reminder per active challenge per day
    $stmt = $pdo->prepare("SELECT c.id, c.title FROM challenges c
                           JOIN challenge_participants cp ON cp.challenge_id = c.id AND cp.user_id = ?
                           WHERE c.is_active = 1 AND CURDATE() BETWEEN c.start_date AND c.end_date");
    $stmt->execute([$user_id]);
    $challenges = $stmt->fetchAll();
    foreach ($challenges as $c) {
        // Check if a reminder exists today
        $check = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'challenge_reminder' AND related_id = ? AND DATE(created_at) = CURDATE()");
        $check->execute([$user_id, $c['id']]);
        if ($check->fetchColumn() == 0) {
            create_notification($user_id, 'Challenge Reminder', 'Log your progress today for: ' . $c['title'], 'challenge_reminder', $c['id']);
        }
    }
}

// Notification functions
function create_notification($user_id, $title, $message, $type = 'system', $related_id = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, related_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$user_id, $title, $message, $type, $related_id]);
}

function get_user_notifications($user_id, $limit = 20) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

function get_unread_notification_count($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function mark_notification_read($notification_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    return $stmt->execute([$notification_id, $user_id]);
}

// Utility functions
function format_date($date) {
    return date('M j, Y', strtotime($date));
}

function format_datetime($datetime) {
    return date('M j, Y g:i A', strtotime($datetime));
}

function calculate_bmi($weight_kg, $height_cm) {
    if ($height_cm <= 0) return 0;
    $height_m = $height_cm / 100;
    return $weight_kg / ($height_m * $height_m);
}

function log_error($message, $context = []) {
    $log_file = __DIR__ . '/../logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $context_str = !empty($context) ? ' ' . json_encode($context) : '';
    $log_entry = "[$timestamp] $message$context_str\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

// Set security headers
set_security_headers();
?>
