-- CREATE DATABASE
CREATE DATABASE IF NOT EXISTS score_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE score_system;

-- =============================
-- ORGANIZATIONS (CREATE FIRST)
-- =============================
CREATE TABLE organizations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    logo VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================
-- USERS
-- =============================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','pm_owner','team_member','leadership','auditor','teacher','student','parent') DEFAULT 'team_member',
    organization_id INT,
    department VARCHAR(100),
    avatar VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE SET NULL
);

-- =============================
-- ALERT RULES (FIXED)
-- =============================
CREATE TABLE alert_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    trigger_type ENUM('score_drop','risk_threshold','milestone_overdue','dependency_overdue') NOT NULL,
    threshold_value DECIMAL(10,2),
    condition_type ENUM('gt','lt','eq','gte','lte') DEFAULT 'lt',
    notification_to JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- =============================
-- PROJECTS
-- =============================
CREATE TABLE projects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    owner_id INT NOT NULL,
    status ENUM('planning','active','completed') DEFAULT 'planning',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id),
    FOREIGN KEY (owner_id) REFERENCES users(id)
);

-- =============================
-- STUDENTS
-- =============================
CREATE TABLE students (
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
    password_hash VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
);

-- =============================
-- CLASSES
-- =============================
CREATE TABLE classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organization_id INT NOT NULL,
    name VARCHAR(100),
    teacher_id INT,
    FOREIGN KEY (organization_id) REFERENCES organizations(id),
    FOREIGN KEY (teacher_id) REFERENCES users(id)
);

-- =============================
-- GRADES
-- =============================
CREATE TABLE grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT,
    class_id INT,
    subject VARCHAR(100),
    score DECIMAL(5,2),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (class_id) REFERENCES classes(id)
);

-- =============================
-- DEFAULT DATA
-- =============================
INSERT INTO organizations (name, code)
VALUES ('Default Org','ORG1');

INSERT INTO users (username,email,password_hash,full_name,role,organization_id)
VALUES ('admin','admin@test.com','$2y$10$fgN7KJ9FQJ7MdF8jKlL9I.5kzlwZ5qF2lZ5kzlwZ5qF2lZ5kzlwZ5q','Admin User','admin',1);

INSERT INTO students (organization_id,student_code,first_name,last_name,password_hash,is_active,guardian_name)
VALUES (1,'ST001','John','Doe','$2y$10$fgN7KJ9FQJ7MdF8jKlL9I.5kzlwZ5qF2lZ5kzlwZ5qF2lZ5kzlwZ5q',1,'Jane Doe');


INSERT INTO classes (organization_id,name,teacher_id)
VALUES (1,'Class A',1);

INSERT INTO grades (student_id,class_id,subject,score)
VALUES (1,1,'Math',90);
