-- Upgrade Script: Add Student and Teacher Roles
-- Run this script to add student and teacher functionality

-- Step 1: Alter the users table to add new roles
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'pm_owner', 'team_member', 'leadership', 'auditor', 'teacher', 'student') DEFAULT 'team_member';

-- Step 2: Insert teacher user (password: teacher123)
INSERT INTO users (username, email, password_hash, full_name, role, department) 
VALUES ('teacher', 'teacher@scoresystem.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Teacher', 'teacher', 'Computer Science')
ON DUPLICATE KEY UPDATE username = username;

-- Step 3: Insert student user (password: student123)
INSERT INTO users (username, email, password_hash, full_name, role, department) 
VALUES ('student', 'student@scoresystem.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Student', 'student', 'Computer Science')
ON DUPLICATE KEY UPDATE username = username;

-- Step 4: Map new users to organization
INSERT INTO user_organizations (user_id, organization_id, is_default) 
SELECT id, 1, TRUE FROM users WHERE username IN ('teacher', 'student')
ON DUPLICATE KEY UPDATE user_id = user_id;
