-- Project Scoring System Database Schema
-- Compatible with MySQL/MariaDB

-- First create the database
CREATE DATABASE IF NOT EXISTS score_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE score_system;

-- Users table with roles
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'pm_owner', 'team_member', 'leadership', 'auditor', 'teacher', 'student', 'parent') DEFAULT 'team_member',
    department VARCHAR(100),
    avatar VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Organizations (for multi-tenant support)
CREATE TABLE IF NOT EXISTS organizations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    logo VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User-Organization mapping
CREATE TABLE IF NOT EXISTS user_organizations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    organization_id INT NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_org (user_id, organization_id)
);

-- Projects table
CREATE TABLE IF NOT EXISTS projects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    owner_id INT NOT NULL,
    team_ids JSON,
    timeline_start DATE,
    timeline_end DATE,
    budget DECIMAL(15,2),
    goals TEXT,
    dependencies TEXT,
    status ENUM('planning', 'active', 'on_hold', 'completed', 'cancelled') DEFAULT 'planning',
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    is_archived BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- Scorecard Templates
CREATE TABLE IF NOT EXISTS scorecard_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    is_default BOOLEAN DEFAULT FALSE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Scorecard Metrics (categories and their weights)
CREATE TABLE IF NOT EXISTS scorecard_metrics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_id INT NOT NULL,
    category VARCHAR(50) NOT NULL,
    category_display VARCHAR(100) NOT NULL,
    weight DECIMAL(5,2) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (template_id) REFERENCES scorecard_templates(id) ON DELETE CASCADE
);

-- Project Scorecard Assignments
CREATE TABLE IF NOT EXISTS project_scorecards (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    template_id INT NOT NULL,
    effective_from DATE,
    effective_to DATE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES scorecard_templates(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Metric Check-ins (manual data capture)
CREATE TABLE IF NOT EXISTS metric_checkins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    metric_id INT NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    value DECIMAL(10,2) NOT NULL,
    max_value DECIMAL(10,2) DEFAULT 100,
    notes TEXT,
    evidence_url VARCHAR(500),
    checked_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (metric_id) REFERENCES scorecard_metrics(id) ON DELETE CASCADE,
    FOREIGN KEY (checked_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_checkin (project_id, metric_id, period_start)
);

-- Project Scores (calculated scores)
CREATE TABLE IF NOT EXISTS project_scores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    schedule_score DECIMAL(5,2),
    quality_score DECIMAL(5,2),
    risk_score DECIMAL(5,2),
    scope_score DECIMAL(5,2),
    stakeholder_score DECIMAL(5,2),
    overall_score DECIMAL(5,2),
    rag_status ENUM('green', 'amber', 'red') DEFAULT 'amber',
    score_details JSON,
    calculated_by INT NOT NULL,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (calculated_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_score (project_id, period_start)
);

-- Risks
CREATE TABLE IF NOT EXISTS risks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category ENUM('technical', 'dependency', 'staffing', 'compliance', 'scope', 'schedule', 'budget', 'other') DEFAULT 'other',
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    probability ENUM('low', 'medium', 'high') DEFAULT 'low',
    `check` ENUM('identified', 'mitigating', 'mitigated', 'occurred') DEFAULT 'identified',
    mitigation_plan TEXT,
    owner_id INT,
    due_date DATE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Dependencies
CREATE TABLE IF NOT EXISTS dependencies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    depends_on_project_id INT,
    depends_on_task VARCHAR(200),
    description TEXT,
    `check` ENUM('pending', 'in_progress', 'completed', 'blocked', 'overdue') DEFAULT 'pending',
    due_date DATE,
    completed_date DATE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (depends_on_project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Milestones
CREATE TABLE IF NOT EXISTS milestones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    due_date DATE,
    completed_date DATE,
    `check` ENUM('pending', 'completed', 'delayed', 'cancelled') DEFAULT 'pending',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Team Members (project-team relationship)
CREATE TABLE IF NOT EXISTS project_team (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    role VARCHAR(100),
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_project_user (project_id, user_id)
);

-- Audit Trail
CREATE TABLE IF NOT EXISTS audit_trail (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- Alerts/Rules
CREATE TABLE IF NOT EXISTS alert_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    trigger_type ENUM('score_drop', 'risk_threshold', 'milestone_overdue', 'dependency_overdue') NOT NULL,
    threshold_value DECIMAL(10,2),
    `condition` ENUM('gt', 'lt', 'eq', 'gte', 'lte') DEFAULT 'lt',
    notification_to JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Alert History
CREATE TABLE IF NOT EXISTS alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    rule_id INT NOT NULL,
    project_id INT,
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    read_by INT,
    read_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rule_id) REFERENCES alert_rules(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (read_by) REFERENCES users(id) ON DELETE SET NULL
);

-- OKRs (Objectives and Key Results)
CREATE TABLE IF NOT EXISTS objectives (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    quarter VARCHAR(20),
    year INT,
    status ENUM('draft', 'active', 'completed', 'cancelled') DEFAULT 'draft',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Project-Objective linkage
CREATE TABLE IF NOT EXISTS project_objectives (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    objective_id INT NOT NULL,
    contribution_weight DECIMAL(5,2) DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (objective_id) REFERENCES objectives(id) ON DELETE CASCADE,
    UNIQUE KEY unique_project_objective (project_id, objective_id)
);

-- Settings
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT,
    updated_by INT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_setting (organization_id, setting_key)
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role) 
VALUES ('admin', 'admin@scoresystem.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE username = username;

-- Insert teacher user (password: teacher123)
INSERT INTO users (username, email, password_hash, full_name, role, department) 
VALUES ('teacher', 'teacher@scoresystem.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Teacher', 'teacher', 'Mathematics')
ON DUPLICATE KEY UPDATE username = username;

-- Insert sample students
INSERT INTO students (organization_id, student_code, first_name, last_name, email, phone, guardian_name, guardian_phone) VALUES
(1, 'STU001', 'John', 'Doe', 'john.doe@school.com', '012345678', 'Mr. Doe', '012345679'),
(1, 'STU002', 'Jane', 'Smith', 'jane.smith@school.com', '012345680', 'Mrs. Smith', '012345681'),
(1, 'STU003', 'Bob', 'Wilson', 'bob.wilson@school.com', '012345682', 'Mr. Wilson', '012345683');

-- Insert default organization
INSERT INTO organizations (name, code, description) 
VALUES ('Default Organization', 'DEFAULT', 'Default organization for the scoring system');

-- Create default scorecard template
INSERT INTO scorecard_templates (organization_id, name, description, is_default, created_by) 
VALUES (1, 'Standard Project Scorecard', 'Default weighted KPI scorecard for project evaluation', TRUE, 1);

-- Insert default metrics for the template
INSERT INTO scorecard_metrics (template_id, category, category_display, weight, display_order) VALUES
(1, 'schedule', 'Schedule Health', 25.00, 1),
(1, 'quality', 'Quality', 20.00, 2),
(1, 'risk', 'Risk Management', 20.00, 3),
(1, 'scope', 'Scope Stability', 15.00, 4),
(1, 'stakeholder', 'Stakeholder Satisfaction', 20.00, 5);

-- Map admin to organization
INSERT INTO user_organizations (user_id, organization_id, is_default) VALUES (1, 1, TRUE);

-- Map teacher to organization
INSERT INTO user_organizations (user_id, organization_id, is_default) VALUES (2, 1, TRUE);

-- Map student to organization
INSERT INTO user_organizations (user_id, organization_id, is_default) VALUES (3, 1, TRUE);

-- Insert default settings
INSERT INTO settings (organization_id, setting_key, setting_value, updated_by) VALUES
(1, 'score_green_threshold', '85', 1),
(1, 'score_amber_threshold', '70', 1),
(1, 'score_red_threshold', '70', 1),
(1, 'alert_score_drop', '10', 1),
(1, 'alert_risk_threshold', '80', 1);

-- Classes table
CREATE TABLE IF NOT EXISTS classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    teacher_id INT,
    room VARCHAR(50),
    schedule VARCHAR(100),
    academic_year VARCHAR(20),
    semester VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Students table
CREATE TABLE IF NOT EXISTS students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    student_code VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other') DEFAULT 'male',
    address TEXT,
    guardian_name VARCHAR(100),
    guardian_phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
);

-- Class_Students (junction table for many-to-many relationship)
CREATE TABLE IF NOT EXISTS class_students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_class_student (class_id, student_id)
);
