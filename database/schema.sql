-- GymFit Hub Complete Database - Full Admin Control System
-- This file handles both new installations and existing database updates

CREATE DATABASE IF NOT EXISTS gymfit_hub;
USE gymfit_hub;

-- =====================================================
-- 1. CREATE ALL TABLES (IF NOT EXISTS)
-- =====================================================

-- Users table with enhanced admin control
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin', 'moderator', 'super_admin') DEFAULT 'user',
    profile_picture VARCHAR(255),
    bio TEXT,
    height DECIMAL(5,2), -- in cm
    weight DECIMAL(5,2), -- in kg
    date_of_birth DATE,
    fitness_level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    goals TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    is_suspended TINYINT(1) DEFAULT 0,
    suspension_reason TEXT,
    suspension_until DATETIME,
    last_login DATETIME,
    login_count INT DEFAULT 0,
    password_reset_token VARCHAR(255),
    password_reset_expires DATETIME,
    email_verified TINYINT(1) DEFAULT 0,
    email_verification_token VARCHAR(255),
    created_by INT, -- Admin who created this user
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_active (is_active),
    INDEX idx_suspended (is_suspended),
    INDEX idx_last_login (last_login),
    INDEX idx_created_by (created_by),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- System Settings table for admin control
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    is_public TINYINT(1) DEFAULT 0, -- Whether users can see this setting
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    INDEX idx_key (setting_key),
    INDEX idx_public (is_public),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Admin Audit Log for complete system tracking
CREATE TABLE IF NOT EXISTS admin_audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL, -- 'user', 'challenge', 'workout', 'system', etc.
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_action (action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- System Logs for monitoring
CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_level ENUM('debug', 'info', 'warning', 'error', 'critical') DEFAULT 'info',
    category VARCHAR(50) NOT NULL, -- 'security', 'performance', 'database', 'api'
    message TEXT NOT NULL,
    context JSON,
    ip_address VARCHAR(45),
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_level (log_level),
    INDEX idx_category (category),
    INDEX idx_created_at (created_at),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- User Sessions for admin control
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    INDEX idx_user (user_id),
    INDEX idx_session (session_id),
    INDEX idx_active (is_active),
    INDEX idx_expires (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin Dashboard Statistics Cache
CREATE TABLE IF NOT EXISTS dashboard_stats_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stat_key VARCHAR(100) UNIQUE NOT NULL,
    stat_value JSON,
    last_calculated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    cache_duration INT DEFAULT 300, -- seconds
    INDEX idx_key (stat_key),
    INDEX idx_calculated (last_calculated)
);

-- Workout plans with enhanced admin control
CREATE TABLE IF NOT EXISTS workout_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    difficulty ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    is_public TINYINT(1) DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0, -- Admin can feature workouts
    is_approved TINYINT(1) DEFAULT 1, -- Admin approval system
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    rejection_reason TEXT,
    view_count INT DEFAULT 0,
    use_count INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0,
    rating_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_public (is_public),
    INDEX idx_featured (is_featured),
    INDEX idx_approved (is_approved),
    INDEX idx_status (approval_status)
);

-- Exercises with enhanced admin control
CREATE TABLE IF NOT EXISTS exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    muscle_group VARCHAR(100),
    equipment VARCHAR(100),
    difficulty ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    instructions TEXT,
    video_url VARCHAR(255),
    image_url VARCHAR(255),
    is_approved TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    view_count INT DEFAULT 0,
    use_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_muscle_group (muscle_group),
    INDEX idx_difficulty (difficulty),
    INDEX idx_approved (is_approved),
    INDEX idx_featured (is_featured),
    INDEX idx_created_by (created_by)
);

-- Workout plan exercises
CREATE TABLE IF NOT EXISTS workout_exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workout_plan_id INT NOT NULL,
    exercise_id INT NOT NULL,
    sets INT DEFAULT 3,
    reps INT DEFAULT 10,
    weight DECIMAL(6,2) DEFAULT 0,
    duration_minutes INT DEFAULT 0,
    rest_seconds INT DEFAULT 60,
    order_index INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workout_plan_id) REFERENCES workout_plans(id) ON DELETE CASCADE,
    FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    INDEX idx_workout_plan (workout_plan_id),
    INDEX idx_exercise (exercise_id)
);

-- Progress tracking with enhanced admin monitoring
CREATE TABLE IF NOT EXISTS progress_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    workout_plan_id INT,
    exercise_id INT,
    date DATE NOT NULL,
    sets INT,
    reps INT,
    weight DECIMAL(6,2),
    duration_minutes INT,
    notes TEXT,
    is_verified TINYINT(1) DEFAULT 0, -- Admin can verify progress
    verified_by INT,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (workout_plan_id) REFERENCES workout_plans(id) ON DELETE SET NULL,
    FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_date (user_id, date),
    INDEX idx_workout (workout_plan_id),
    INDEX idx_exercise (exercise_id),
    INDEX idx_verified (is_verified)
);

-- Body measurements
CREATE TABLE IF NOT EXISTS body_measurements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    weight DECIMAL(5,2),
    bmi DECIMAL(4,2),
    body_fat_percentage DECIMAL(4,2),
    chest_cm DECIMAL(5,2),
    waist_cm DECIMAL(5,2),
    hips_cm DECIMAL(5,2),
    biceps_cm DECIMAL(5,2),
    thighs_cm DECIMAL(5,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, date)
);

-- Community posts with admin moderation
CREATE TABLE IF NOT EXISTS community_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    post_type ENUM('general', 'progress', 'question', 'motivation') DEFAULT 'general',
    likes_count INT DEFAULT 0,
    comments_count INT DEFAULT 0,
    is_approved TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    is_pinned TINYINT(1) DEFAULT 0,
    view_count INT DEFAULT 0,
    moderation_status ENUM('pending', 'approved', 'rejected', 'flagged') DEFAULT 'approved',
    moderation_notes TEXT,
    moderated_by INT,
    moderated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_approved (is_approved),
    INDEX idx_featured (is_featured),
    INDEX idx_pinned (is_pinned),
    INDEX idx_moderation (moderation_status),
    INDEX idx_created_at (created_at)
);

-- Post likes
CREATE TABLE IF NOT EXISTS post_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (post_id, user_id),
    INDEX idx_post_id (post_id),
    INDEX idx_user_id (user_id)
);

-- Post comments with moderation
CREATE TABLE IF NOT EXISTS post_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    is_approved TINYINT(1) DEFAULT 1,
    moderation_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    moderation_notes TEXT,
    moderated_by INT,
    moderated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_post_id (post_id),
    INDEX idx_user_id (user_id),
    INDEX idx_approved (is_approved),
    INDEX idx_moderation (moderation_status)
);

-- Challenges with enhanced admin control
CREATE TABLE IF NOT EXISTS challenges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    challenge_type ENUM('workout', 'weight_loss', 'strength', 'endurance', 'consistency') DEFAULT 'workout',
    duration_days INT NOT NULL,
    target_value DECIMAL(8,2),
    target_unit VARCHAR(50),
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    is_approved TINYINT(1) DEFAULT 1,
    max_participants INT DEFAULT 0, -- 0 = unlimited
    current_participants INT DEFAULT 0,
    view_count INT DEFAULT 0,
    created_by INT NOT NULL,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_active (is_active),
    INDEX idx_featured (is_featured),
    INDEX idx_approved (is_approved),
    INDEX idx_dates (start_date, end_date),
    INDEX idx_created_by (created_by)
);

-- Challenge participants with admin tracking
CREATE TABLE IF NOT EXISTS challenge_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    challenge_id INT NOT NULL,
    user_id INT NOT NULL,
    current_progress DECIMAL(8,2) DEFAULT 0,
    completed TINYINT(1) DEFAULT 0,
    completion_date DATE,
    is_verified TINYINT(1) DEFAULT 0,
    verified_by INT,
    verified_at TIMESTAMP NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_participant (challenge_id, user_id),
    INDEX idx_challenge (challenge_id),
    INDEX idx_user (user_id),
    INDEX idx_completed (completed),
    INDEX idx_verified (is_verified)
);

-- Notifications with admin control
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('workout_reminder', 'challenge_invite', 'community_post', 'system', 'admin_alert') DEFAULT 'system',
    is_read TINYINT(1) DEFAULT 0,
    is_sent TINYINT(1) DEFAULT 0, -- Email notification sent
    related_id INT, -- ID of related post, challenge, etc.
    related_type VARCHAR(50), -- Type of related entity
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    scheduled_at TIMESTAMP NULL, -- For scheduled notifications
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_type (type),
    INDEX idx_priority (priority),
    INDEX idx_scheduled (scheduled_at),
    INDEX idx_created_at (created_at)
);

-- Contact messages with admin management
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    is_replied TINYINT(1) DEFAULT 0,
    status ENUM('new', 'in_progress', 'resolved', 'spam') DEFAULT 'new',
    assigned_to INT, -- Admin assigned to handle this
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_read (is_read),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_assigned (assigned_to),
    INDEX idx_created_at (created_at)
);

-- Admin API Keys for system integration
CREATE TABLE IF NOT EXISTS admin_api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    api_key VARCHAR(255) UNIQUE NOT NULL,
    permissions JSON, -- Array of allowed permissions
    is_active TINYINT(1) DEFAULT 1,
    last_used TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_key (api_key),
    INDEX idx_active (is_active),
    INDEX idx_expires (expires_at)
);

-- Database Backup Log
CREATE TABLE IF NOT EXISTS backup_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    backup_type ENUM('full', 'incremental', 'user_data', 'system_data') DEFAULT 'full',
    filename VARCHAR(255) NOT NULL,
    file_size BIGINT,
    status ENUM('pending', 'in_progress', 'completed', 'failed') DEFAULT 'pending',
    error_message TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_type (backup_type),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- 2. INSERT DEFAULT DATA
-- =====================================================

-- Insert default system settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('site_name', 'GymFit Hub', 'string', 'Website name', 1),
('site_description', 'Comprehensive Fitness Management Platform', 'string', 'Website description', 1),
('maintenance_mode', '0', 'boolean', 'Maintenance mode status', 1),
('user_registration', '1', 'boolean', 'Allow user registration', 0),
('email_verification', '0', 'boolean', 'Require email verification', 0),
('max_file_upload_size', '5242880', 'integer', 'Maximum file upload size in bytes', 0),
('session_timeout', '3600', 'integer', 'Session timeout in seconds', 0),
('challenge_approval_required', '0', 'boolean', 'Require admin approval for challenges', 0),
('workout_approval_required', '0', 'boolean', 'Require admin approval for workouts', 0),
('post_moderation_required', '0', 'boolean', 'Require moderation for community posts', 0),
('auto_backup_enabled', '1', 'boolean', 'Enable automatic database backups', 0),
('backup_frequency_hours', '24', 'integer', 'Backup frequency in hours', 0),
('max_login_attempts', '5', 'integer', 'Maximum login attempts before lockout', 0),
('lockout_duration_minutes', '30', 'integer', 'Account lockout duration in minutes', 0),
('system_notifications', '1', 'boolean', 'Enable system notifications', 0);

-- Insert default admin user (password: admin123)
INSERT IGNORE INTO users (name, email, password_hash, role, is_active, email_verified) VALUES 
('Super Admin', 'admin@gymfithub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', 1, 1);

-- Sample exercises
INSERT IGNORE INTO exercises (name, description, muscle_group, equipment, difficulty, instructions, created_by) VALUES
('Push-ups', 'Classic bodyweight exercise for chest, shoulders, and triceps', 'Chest', 'Bodyweight', 'beginner', 'Start in plank position, lower body until chest nearly touches ground, push back up', 1),
('Squats', 'Fundamental lower body exercise', 'Legs', 'Bodyweight', 'beginner', 'Stand with feet shoulder-width apart, lower hips back and down, return to standing', 1),
('Pull-ups', 'Upper body strength exercise', 'Back', 'Pull-up bar', 'intermediate', 'Hang from bar, pull body up until chin over bar, lower with control', 1),
('Deadlift', 'Compound exercise for posterior chain', 'Back', 'Barbell', 'advanced', 'Stand with feet hip-width, grip bar, lift by extending hips and knees', 1),
('Bench Press', 'Classic chest exercise', 'Chest', 'Barbell', 'intermediate', 'Lie on bench, lower bar to chest, press back up', 1),
('Plank', 'Core stability exercise', 'Core', 'Bodyweight', 'beginner', 'Hold body in straight line from head to heels', 1),
('Lunges', 'Unilateral leg exercise', 'Legs', 'Bodyweight', 'beginner', 'Step forward, lower back knee toward ground, return to start', 1),
('Overhead Press', 'Shoulder strength exercise', 'Shoulders', 'Dumbbells', 'intermediate', 'Press weights overhead while maintaining core stability', 1);

-- Sample workout plans
INSERT IGNORE INTO workout_plans (user_id, name, description, difficulty, is_public, is_featured) VALUES
(1, 'Beginner Full Body', 'Complete workout for beginners', 'beginner', 1, 1),
(1, 'Intermediate Strength', 'Strength-focused routine', 'intermediate', 1, 1),
(1, 'Advanced Powerlifting', 'Powerlifting program', 'advanced', 1, 0);

-- Sample workout exercises
INSERT IGNORE INTO workout_exercises (workout_plan_id, exercise_id, sets, reps, weight, order_index) VALUES
(1, 1, 3, 10, 0, 1),
(1, 2, 3, 15, 0, 2),
(1, 6, 3, 30, 0, 3),
(2, 3, 3, 8, 0, 1),
(2, 4, 3, 5, 0, 2),
(2, 5, 3, 8, 0, 3),
(3, 4, 5, 3, 0, 1),
(3, 5, 5, 5, 0, 2),
(3, 8, 3, 8, 0, 3);

-- Sample community posts
INSERT IGNORE INTO community_posts (user_id, title, content, post_type, is_featured) VALUES
(1, 'Welcome to GymFit Hub!', 'Welcome everyone to our fitness community! Share your progress, ask questions, and motivate each other.', 'general', 1),
(1, 'My 30-day transformation', 'Just completed my first month of consistent workouts. Feeling stronger and more confident!', 'progress', 0),
(1, 'Tips for beginners', 'Start slow, focus on form, and be consistent. You don\'t need to be perfect, just show up!', 'motivation', 1);

-- Sample challenges
INSERT IGNORE INTO challenges (title, description, challenge_type, duration_days, target_value, target_unit, start_date, end_date, created_by, is_featured) VALUES
('30-Day Push-up Challenge', 'Build upper body strength with daily push-ups', 'strength', 30, 100, 'push-ups', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1, 1),
('Summer Body Challenge', 'Get ready for summer with this 8-week program', 'workout', 56, 8, 'weeks', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 56 DAY), 1, 0),
('Consistency Challenge', 'Work out 5 days a week for 4 weeks', 'consistency', 28, 20, 'workouts', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 28 DAY), 1, 1);

-- Insert initial dashboard stats cache
INSERT IGNORE INTO dashboard_stats_cache (stat_key, stat_value, cache_duration) VALUES
('total_users', '{"value": 1, "last_updated": "2024-01-01 00:00:00"}', 300),
('active_challenges', '{"value": 3, "last_updated": "2024-01-01 00:00:00"}', 300),
('total_workouts', '{"value": 3, "last_updated": "2024-01-01 00:00:00"}', 300),
 ('total_exercises', '{"value": 8, "last_updated": "2024-01-01 00:00:00"}', 300);

-- =====================================================
-- 3. UPDATE EXISTING DATA (for existing installations)
-- =====================================================

-- Update existing admin user to super_admin role
UPDATE users SET role = 'super_admin' WHERE email = 'admin@gymfithub.com' AND role != 'super_admin';

-- Update existing data (skip if columns don't exist)
-- These updates will be handled by the admin panel after first login

-- =====================================================
-- 4. SUCCESS MESSAGE
-- =====================================================

SELECT 'GymFit Hub database setup completed successfully! Full admin control system is now active.' AS status;
