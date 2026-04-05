<?php
/**
 * Database Class
 * Handles database connection and queries
 */

class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Check if we need to add new tables (students, classes, class_students)
            $this->ensureTablesExist();
            
        } catch (PDOException $e) {
            // Try to create database first, then connect
            try {
                $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
                $tempPdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $tempPdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $tempPdo->exec("USE " . DB_NAME);
                
                // Read and execute SQL file
                $sqlFile = dirname(__DIR__) . '/database.sql';
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $sql = preg_replace('/--[^\n]*/', '', $sql);
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    foreach ($statements as $statement) {
                        if (!empty($statement) && strlen($statement) > 10) {
                            try { $tempPdo->exec($statement); } catch (Exception $ex) {}
                        }
                    }
                }
                
                $this->pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, $options);
                
                // Ensure new tables exist
                $this->ensureTablesExist();
                
            } catch (PDOException $e2) {
                die("Database connection failed. Please check config/config.php");
            }
        }
    }
    
    private function tableExists($table) {
        $table = str_replace(['\\', "'"], ['', "\\'"], $table);
        $stmt = $this->pdo->query("SHOW TABLES LIKE '{$table}'");
        return $stmt->fetchColumn() !== false;
    }
    
    private function columnExists($table, $column) {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM `{$table}`");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (($row['Field'] ?? null) === $column) {
                return true;
            }
        }
        return false;
    }
    
    private function indexExists($table, $indexName) {
        $stmt = $this->pdo->query("SHOW INDEX FROM `{$table}`");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $index) {
            if (($index['Key_name'] ?? null) === $indexName) {
                return true;
            }
        }
        return false;
    }
    
    private function safeExec($sql) {
        try {
            $this->pdo->exec($sql);
            return true;
        } catch (Exception $e) {
            error_log("Migration SQL skipped: " . $e->getMessage());
            return false;
        }
    }
    
    private function addColumnIfMissing($table, $column, $definition) {
        if (!$this->columnExists($table, $column)) {
            $this->safeExec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }
    
    private function ensureDefaultScorecardMetrics($templateId) {
        $defaultMetrics = [
            ['name' => 'Schedule Health', 'category' => 'schedule', 'display_order' => 1],
            ['name' => 'Quality Health', 'category' => 'quality', 'display_order' => 2],
            ['name' => 'Risk Health', 'category' => 'risk', 'display_order' => 3],
            ['name' => 'Scope Health', 'category' => 'scope', 'display_order' => 4],
            ['name' => 'Stakeholder Health', 'category' => 'stakeholder', 'display_order' => 5],
        ];
        
        foreach ($defaultMetrics as $metric) {
            $existingMetric = $this->fetchRow(
                "SELECT id FROM scorecard_metrics WHERE template_id = ? AND category = ? LIMIT 1",
                [$templateId, $metric['category']]
            );
            
            if (!$existingMetric) {
                $this->insert('scorecard_metrics', [
                    'template_id' => $templateId,
                    'name' => $metric['name'],
                    'category' => $metric['category'],
                    'metric_type' => 'percentage',
                    'target_value' => 100,
                    'min_value' => 0,
                    'max_value' => 100,
                    'display_order' => $metric['display_order'],
                    'weight' => 1,
                    'is_active' => 1
                ]);
            }
        }
    }
    
    // Ensure all required tables exist
    private function ensureTablesExist() {
        try {
            // Create organizations table first (no dependencies)
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'organizations'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS organizations (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    name VARCHAR(100) NOT NULL,
                    code VARCHAR(20) UNIQUE NOT NULL,
                    description TEXT,
                    logo VARCHAR(255),
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )");
                $this->pdo->exec("INSERT IGNORE INTO organizations (id, name, code) VALUES (1, 'Default Org', 'ORG1')");
            }
            
            // Create users table (depends on organizations)
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'users'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS users (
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
                )");
                $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
                $stmt = $this->pdo->prepare("INSERT IGNORE INTO users (username, email, password_hash, full_name, role, organization_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(['admin', 'admin@example.com', $adminHash, 'Administrator', 'admin', 1, 1]);
            }
            
            // Create students table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'students'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS students (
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
                )");
                $studentHash = password_hash('ST001123', PASSWORD_DEFAULT);
                $stmt = $this->pdo->prepare("INSERT IGNORE INTO students (organization_id, student_code, first_name, last_name, password_hash, is_active, guardian_name) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([1, 'ST001', 'John', 'Doe', $studentHash, 1, 'Jane Doe']);
            }
            
            // Create classes table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'classes'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS classes (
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
                )");
            }
            
            // Create class_students table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'class_students'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS class_students (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    class_id INT NOT NULL,
                    student_id INT NOT NULL,
                    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
                    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_class_student (class_id, student_id)
                )");
            }
            
            // Create subjects table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'subjects'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    organization_id INT NOT NULL,
                    teacher_id INT,
                    name VARCHAR(100) NOT NULL,
                    description VARCHAR(200),
                    credit_hours INT,
                    semester VARCHAR(100),
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
                    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
                )");
            }
            
            // Create projects table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'projects'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS projects (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    organization_id INT NOT NULL,
                    name VARCHAR(200) NOT NULL,
                    code VARCHAR(20) UNIQUE NOT NULL,
                    description TEXT,
                    owner_id INT NOT NULL,
                    status ENUM('planning','active','completed','on_hold','cancelled') DEFAULT 'planning',
                    start_date DATE,
                    end_date DATE,
                    budget DECIMAL(12,2),
                    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
                    is_archived BOOLEAN DEFAULT FALSE,
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
                    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT
                )");
            } else {
                // Add missing columns to existing projects table
                try {
                    $stmt = $this->pdo->query("DESCRIBE projects");
                    $columns = array_map(function($row) { return $row['Field']; }, $stmt->fetchAll(PDO::FETCH_ASSOC));
                    
                    if (!in_array('is_archived', $columns)) {
                        $this->pdo->exec("ALTER TABLE projects ADD COLUMN is_archived BOOLEAN DEFAULT FALSE");
                    }
                    if (!in_array('priority', $columns)) {
                        $this->pdo->exec("ALTER TABLE projects ADD COLUMN priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium'");
                    }
                } catch (Exception $e) {}
            }
            
            // Create project_scores table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'project_scores'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS project_scores (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    overall_score DECIMAL(5,2),
                    rag_status ENUM('green','amber','red') DEFAULT 'green',
                    period_end DATE,
                    score_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
                )");
            } else {
                // Add missing columns if they don't exist
                try {
                    $stmt = $this->pdo->query("DESCRIBE project_scores");
                    $columns = array_map(function($row) { return $row['Field']; }, $stmt->fetchAll(PDO::FETCH_ASSOC));
                    
                    if (!in_array('period_end', $columns)) {
                        $this->pdo->exec("ALTER TABLE project_scores ADD COLUMN period_end DATE AFTER rag_status");
                    }
                } catch (Exception $e) {}
            }
            
            // Create scorecards table (alternative/legacy name)
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'scorecards'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS scorecards (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    overall_score DECIMAL(5,2),
                    rag_status ENUM('green','amber','red') DEFAULT 'green',
                    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
                )");
            }
            
            // Create scorecard_templates table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'scorecard_templates'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS scorecard_templates (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    organization_id INT NOT NULL,
                    name VARCHAR(100) NOT NULL,
                    description TEXT,
                    template_data JSON,
                    is_default BOOLEAN DEFAULT FALSE,
                    is_active BOOLEAN DEFAULT TRUE,
                    created_by INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
                )");
                // Insert default template
                $stmt = $this->pdo->prepare("INSERT IGNORE INTO scorecard_templates (organization_id, name, description, is_default, created_by) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([1, 'Default Template', 'Default scoring template', 1, 1]);
            }
            
            // Create scorecard_metrics table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'scorecard_metrics'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS scorecard_metrics (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    template_id INT NOT NULL,
                    name VARCHAR(100) NOT NULL,
                    description TEXT,
                    metric_type ENUM('numeric', 'percentage', 'boolean', 'text') DEFAULT 'numeric',
                    target_value DECIMAL(10,2),
                    min_value DECIMAL(10,2) DEFAULT 0,
                    max_value DECIMAL(10,2) DEFAULT 100,
                    display_order INT DEFAULT 0,
                    weight DECIMAL(5,2) DEFAULT 1.0,
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (template_id) REFERENCES scorecard_templates(id) ON DELETE CASCADE
                )");
            }
            
            // Create grades table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'grades'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS grades (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    student_id INT NOT NULL,
                    class_id INT NOT NULL,
                    academic_year VARCHAR(20),
                    semester VARCHAR(20),
                    subject VARCHAR(100),
                    score_type ENUM('homework', 'quiz', 'midterm', 'final', 'project', 'participation') DEFAULT 'homework',
                    score DECIMAL(5,2),
                    max_score DECIMAL(5,2) DEFAULT 100,
                    weight DECIMAL(5,2) DEFAULT 1.0,
                    graded_by INT,
                    graded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    notes TEXT,
                    is_deleted BOOLEAN DEFAULT FALSE,
                    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                    FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
                )");
            }
            
            // Create attendance table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'attendance'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    student_id INT NOT NULL,
                    class_id INT NOT NULL,
                    date DATE NOT NULL,
                    status ENUM('present', 'absent', 'late', 'excused') DEFAULT 'present',
                    notes TEXT,
                    recorded_by INT,
                    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
                    UNIQUE KEY unique_attendance (student_id, class_id, date)
                )");
            }
            
            // Create risks table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'risks'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS risks (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    title VARCHAR(200) NOT NULL,
                    description TEXT,
                    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
                    probability ENUM('low', 'medium', 'high') DEFAULT 'medium',
                    impact ENUM('low', 'medium', 'high') DEFAULT 'medium',
                    mitigation_strategy TEXT,
                    owner_id INT,
                    status ENUM('identified', 'mitigating', 'resolved', 'closed') DEFAULT 'identified',
                    `check` ENUM('open', 'mitigated', 'closed') DEFAULT 'open',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
                )");
            } else {
                // Add missing columns if they don't exist
                try {
                    $stmt = $this->pdo->query("DESCRIBE risks");
                    $columns = array_map(function($row) { return $row['Field']; }, $stmt->fetchAll(PDO::FETCH_ASSOC));
                    
                    if (!in_array('severity', $columns)) {
                        $this->pdo->exec("ALTER TABLE risks ADD COLUMN severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium' AFTER title");
                    }
                    if (!in_array('check', $columns)) {
                        $this->pdo->exec("ALTER TABLE risks ADD COLUMN `check` ENUM('open', 'mitigated', 'closed') DEFAULT 'open' AFTER status");
                    }
                } catch (Exception $e) {}
            }
            
            // Create notifications table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'notifications'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    title VARCHAR(200),
                    message TEXT,
                    type ENUM('info', 'warning', 'error', 'success') DEFAULT 'info',
                    is_read BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )");
            }
            
            // Create alert_rules table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'alert_rules'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS alert_rules (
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
                )");
            }
            
            // Create timetable table
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'timetable'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS timetable (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    class_id INT NOT NULL,
                    subject VARCHAR(100),
                    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
                    start_time TIME NOT NULL,
                    end_time TIME NOT NULL,
                    teacher_id INT,
                    room VARCHAR(50),
                    is_active BOOLEAN DEFAULT TRUE,
                    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
                    UNIQUE KEY unique_timetable (class_id, day_of_week, start_time)
                )");
            }
            
            // Create class_timetable table (used by Timetable class)
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'class_timetable'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS class_timetable (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    class_id INT NOT NULL,
                    subject VARCHAR(100),
                    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
                    start_time TIME NOT NULL,
                    end_time TIME NOT NULL,
                    teacher_id INT,
                    room VARCHAR(50),
                    academic_year VARCHAR(20),
                    semester VARCHAR(20),
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
                    UNIQUE KEY unique_schedule (class_id, day_of_week, start_time)
                )");
            }
            
            // Ensure students table has password_hash column
            try {
                $stmt = $this->pdo->query("DESCRIBE students");
                $columns = array_map(function($row) { return $row['Field']; }, $stmt->fetchAll(PDO::FETCH_ASSOC));
                
                if (!in_array('password_hash', $columns)) {
                    $this->pdo->exec("ALTER TABLE students ADD COLUMN password_hash VARCHAR(255) NULL AFTER guardian_phone");
                }
            } catch (Exception $e) {
                // Column might already exist
            }
            
            // Upgrade existing tables to the full application schema.
            $this->safeExec("ALTER TABLE users MODIFY COLUMN role ENUM('admin','pm_owner','team_member','leadership','auditor','teacher','student','parent') DEFAULT 'team_member'");
            $this->safeExec("ALTER TABLE projects MODIFY COLUMN status ENUM('planning','active','completed','on_hold','cancelled') DEFAULT 'planning'");
            
            $this->addColumnIfMissing('users', 'organization_id', "INT NULL AFTER role");
            $this->addColumnIfMissing('users', 'department', "VARCHAR(100) NULL AFTER organization_id");
            $this->addColumnIfMissing('users', 'avatar', "VARCHAR(255) NULL AFTER department");
            $this->addColumnIfMissing('users', 'is_active', "BOOLEAN DEFAULT TRUE AFTER avatar");
            $this->addColumnIfMissing('users', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            $this->addColumnIfMissing('users', 'updated_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            
            $this->addColumnIfMissing('students', 'phone', "VARCHAR(20) NULL AFTER email");
            $this->addColumnIfMissing('students', 'date_of_birth', "DATE NULL AFTER phone");
            $this->addColumnIfMissing('students', 'gender', "ENUM('male', 'female', 'other') DEFAULT 'male' AFTER date_of_birth");
            $this->addColumnIfMissing('students', 'address', "TEXT NULL AFTER gender");
            $this->addColumnIfMissing('students', 'guardian_name', "VARCHAR(100) NULL AFTER address");
            $this->addColumnIfMissing('students', 'guardian_phone', "VARCHAR(20) NULL AFTER guardian_name");
            $this->addColumnIfMissing('students', 'avatar', "VARCHAR(255) NULL AFTER password_hash");
            $this->addColumnIfMissing('students', 'is_active', "BOOLEAN DEFAULT TRUE AFTER avatar");
            $this->addColumnIfMissing('students', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            $this->addColumnIfMissing('students', 'updated_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            
            $this->addColumnIfMissing('classes', 'code', "VARCHAR(20) NULL AFTER name");
            $this->addColumnIfMissing('classes', 'description', "TEXT NULL AFTER code");
            $this->addColumnIfMissing('classes', 'room', "VARCHAR(50) NULL AFTER teacher_id");
            $this->addColumnIfMissing('classes', 'schedule', "VARCHAR(100) NULL AFTER room");
            $this->addColumnIfMissing('classes', 'academic_year', "VARCHAR(20) NULL AFTER schedule");
            $this->addColumnIfMissing('classes', 'semester', "VARCHAR(20) NULL AFTER academic_year");
            $this->addColumnIfMissing('classes', 'is_active', "BOOLEAN DEFAULT TRUE AFTER semester");
            $this->addColumnIfMissing('classes', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            $this->addColumnIfMissing('classes', 'updated_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            $this->safeExec("UPDATE classes SET code = CONCAT('CLS', LPAD(id, 3, '0')) WHERE code IS NULL OR TRIM(code) = ''");
            
            $this->addColumnIfMissing('projects', 'start_date', "DATE NULL AFTER status");
            $this->addColumnIfMissing('projects', 'end_date', "DATE NULL AFTER start_date");
            $this->addColumnIfMissing('projects', 'budget', "DECIMAL(12,2) NULL AFTER end_date");
            $this->addColumnIfMissing('projects', 'priority', "ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium' AFTER budget");
            $this->addColumnIfMissing('projects', 'is_archived', "BOOLEAN DEFAULT FALSE AFTER priority");
            $this->addColumnIfMissing('projects', 'is_active', "BOOLEAN DEFAULT TRUE AFTER is_archived");
            $this->addColumnIfMissing('projects', 'updated_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            
            $this->addColumnIfMissing('project_scores', 'period_start', "DATE NULL AFTER project_id");
            $this->addColumnIfMissing('project_scores', 'period_end', "DATE NULL AFTER rag_status");
            $this->addColumnIfMissing('project_scores', 'schedule_score', "DECIMAL(5,2) NULL AFTER period_end");
            $this->addColumnIfMissing('project_scores', 'quality_score', "DECIMAL(5,2) NULL AFTER schedule_score");
            $this->addColumnIfMissing('project_scores', 'risk_score', "DECIMAL(5,2) NULL AFTER quality_score");
            $this->addColumnIfMissing('project_scores', 'scope_score', "DECIMAL(5,2) NULL AFTER risk_score");
            $this->addColumnIfMissing('project_scores', 'stakeholder_score', "DECIMAL(5,2) NULL AFTER scope_score");
            $this->addColumnIfMissing('project_scores', 'score_details', "JSON NULL AFTER overall_score");
            $this->addColumnIfMissing('project_scores', 'calculated_by', "INT NULL AFTER score_details");
            $this->addColumnIfMissing('project_scores', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            
            $this->addColumnIfMissing('scorecard_metrics', 'category', "VARCHAR(50) DEFAULT 'general' AFTER description");
            
            $this->addColumnIfMissing('grades', 'academic_year', "VARCHAR(20) NULL AFTER class_id");
            $this->addColumnIfMissing('grades', 'semester', "VARCHAR(20) NULL AFTER academic_year");
            $this->addColumnIfMissing('grades', 'score_type', "ENUM('homework', 'quiz', 'midterm', 'final', 'project', 'participation') DEFAULT 'homework' AFTER subject");
            $this->addColumnIfMissing('grades', 'max_score', "DECIMAL(5,2) DEFAULT 100 AFTER score");
            $this->addColumnIfMissing('grades', 'weight', "DECIMAL(5,2) DEFAULT 1.0 AFTER max_score");
            $this->addColumnIfMissing('grades', 'graded_by', "INT NULL AFTER weight");
            $this->addColumnIfMissing('grades', 'graded_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER graded_by");
            $this->addColumnIfMissing('grades', 'notes', "TEXT NULL AFTER graded_at");
            $this->addColumnIfMissing('grades', 'is_deleted', "BOOLEAN DEFAULT FALSE AFTER notes");
            
            $this->addColumnIfMissing('risks', 'probability', "ENUM('low', 'medium', 'high') DEFAULT 'medium' AFTER severity");
            $this->addColumnIfMissing('risks', 'impact', "ENUM('low', 'medium', 'high') DEFAULT 'medium' AFTER probability");
            $this->addColumnIfMissing('risks', 'mitigation_strategy', "TEXT NULL AFTER impact");
            $this->addColumnIfMissing('risks', 'owner_id', "INT NULL AFTER mitigation_strategy");
            $this->addColumnIfMissing('risks', 'category', "VARCHAR(50) NULL AFTER description");
            $this->addColumnIfMissing('risks', 'created_by', "INT NULL AFTER owner_id");
            $this->addColumnIfMissing('risks', 'updated_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            
            if ($this->tableExists('notifications')) {
                $this->addColumnIfMissing('notifications', 'link', "VARCHAR(255) NULL AFTER type");
                $this->addColumnIfMissing('notifications', 'read_by', "INT NULL AFTER is_read");
                $this->addColumnIfMissing('notifications', 'read_at', "DATETIME NULL AFTER read_by");
            }
            
            if (!$this->tableExists('project_team')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS project_team (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    user_id INT NOT NULL,
                    role VARCHAR(100) DEFAULT 'Member',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_project_user (project_id, user_id),
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )");
            }
            
            if (!$this->tableExists('project_scorecards')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS project_scorecards (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    template_id INT NOT NULL,
                    effective_from DATE NOT NULL,
                    effective_to DATE NULL,
                    created_by INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                    FOREIGN KEY (template_id) REFERENCES scorecard_templates(id) ON DELETE CASCADE,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
                )");
            }
            
            if (!$this->tableExists('metric_checkins')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS metric_checkins (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    metric_id INT NOT NULL,
                    period_start DATE NOT NULL,
                    period_end DATE NOT NULL,
                    value DECIMAL(10,2) DEFAULT 0,
                    max_value DECIMAL(10,2) DEFAULT 100,
                    notes TEXT,
                    created_by INT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_metric_checkin (project_id, metric_id, period_start),
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                    FOREIGN KEY (metric_id) REFERENCES scorecard_metrics(id) ON DELETE CASCADE,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                )");
            }
            
            if (!$this->tableExists('milestones')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS milestones (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    title VARCHAR(200) NOT NULL,
                    description TEXT,
                    due_date DATE,
                    status ENUM('pending','in_progress','completed','overdue') DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
                )");
            }
            
            if (!$this->tableExists('dependencies')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS dependencies (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    project_id INT NOT NULL,
                    depends_on_project_id INT NOT NULL,
                    dependency_type VARCHAR(50) DEFAULT 'blocks',
                    status ENUM('active','resolved') DEFAULT 'active',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                    FOREIGN KEY (depends_on_project_id) REFERENCES projects(id) ON DELETE CASCADE
                )");
            }
            
            if (!$this->tableExists('settings')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS settings (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    organization_id INT NOT NULL,
                    setting_key VARCHAR(100) NOT NULL,
                    setting_value TEXT,
                    updated_by INT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_org_setting (organization_id, setting_key),
                    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
                    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
                )");
            }
            
            if (!$this->tableExists('risk_rules')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS risk_rules (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    organization_id INT NOT NULL,
                    rule_type ENUM('low_score','low_attendance') NOT NULL,
                    threshold_value DECIMAL(10,2) NOT NULL,
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
                )");
            }
            
            if (!$this->tableExists('grade_categories')) {
                $this->safeExec("CREATE TABLE IF NOT EXISTS grade_categories (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    class_id INT NOT NULL,
                    name VARCHAR(100) NOT NULL,
                    weight DECIMAL(5,2) DEFAULT 1.0,
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
                )");
            }
            
            if ($this->tableExists('subjects')) {
                $this->addColumnIfMissing('subjects', 'organization_id', "INT NOT NULL AFTER id");
                $this->addColumnIfMissing('subjects', 'teacher_id', "INT NULL AFTER organization_id");
                $this->addColumnIfMissing('subjects', 'description', "VARCHAR(200) NULL AFTER name");
                $this->addColumnIfMissing('subjects', 'credit_hours', "INT NULL AFTER description");
                $this->addColumnIfMissing('subjects', 'semester', "VARCHAR(100) NULL AFTER credit_hours");
                $this->addColumnIfMissing('subjects', 'is_active', "BOOLEAN DEFAULT TRUE AFTER semester");
                $this->addColumnIfMissing('subjects', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
                $this->addColumnIfMissing('subjects', 'updated_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            }
            
            $this->safeExec("UPDATE risks SET `check` = 'open' WHERE `check` IS NULL OR TRIM(`check`) = ''");
            $this->safeExec("UPDATE projects SET priority = 'medium' WHERE priority IS NULL OR TRIM(priority) = ''");
            
            $this->pdo->exec("INSERT IGNORE INTO organizations (id, name, code) VALUES (1, 'Default Org', 'ORG1')");
            
            $adminRow = $this->fetchRow("SELECT id, email, full_name FROM users WHERE username = 'admin' LIMIT 1");
            $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
            if (!$adminRow) {
                $this->insert('users', [
                    'username' => 'admin',
                    'email' => 'admin@example.com',
                    'password_hash' => $adminHash,
                    'full_name' => 'Administrator',
                    'role' => 'admin',
                    'organization_id' => 1,
                    'is_active' => 1
                ]);
                $adminRow = $this->fetchRow("SELECT id, email, full_name FROM users WHERE username = 'admin' LIMIT 1");
            } elseif (in_array($adminRow['email'], ['admin@test.com', 'admin@example.com'], true) && in_array($adminRow['full_name'], ['Admin User', 'Administrator'], true)) {
                $this->update('users', [
                    'email' => 'admin@example.com',
                    'full_name' => 'Administrator',
                    'role' => 'admin',
                    'organization_id' => 1,
                    'is_active' => 1,
                    'password_hash' => $adminHash
                ], 'id = ?', [$adminRow['id']]);
            }
            
            $studentRow = $this->fetchRow("SELECT id, first_name, last_name, guardian_name FROM students WHERE student_code = 'ST001' LIMIT 1");
            $studentHash = password_hash('ST001123', PASSWORD_DEFAULT);
            if (!$studentRow) {
                $this->insert('students', [
                    'organization_id' => 1,
                    'student_code' => 'ST001',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'guardian_name' => 'Jane Doe',
                    'password_hash' => $studentHash,
                    'is_active' => 1
                ]);
                $studentRow = $this->fetchRow("SELECT id FROM students WHERE student_code = 'ST001' LIMIT 1");
            } elseif (
                ($studentRow['first_name'] ?? '') === 'John' &&
                ($studentRow['last_name'] ?? '') === 'Doe' &&
                ($studentRow['guardian_name'] ?? '') === 'Jane Doe'
            ) {
                $this->update('students', ['password_hash' => $studentHash, 'is_active' => 1], 'id = ?', [$studentRow['id']]);
            }
            
            if ((int) $this->fetchColumn("SELECT COUNT(*) FROM classes") === 0) {
                $this->insert('classes', [
                    'organization_id' => 1,
                    'name' => 'Class A',
                    'code' => 'CLS001',
                    'description' => 'Default sample class',
                    'academic_year' => date('Y') . '-' . (date('Y') + 1),
                    'semester' => '1',
                    'is_active' => 1
                ]);
            }
            
            $defaultTeacherId = $this->fetchColumn("SELECT id FROM users WHERE role = 'teacher' ORDER BY id ASC LIMIT 1");
            if (!$defaultTeacherId) {
                $defaultTeacherId = $this->fetchColumn("SELECT id FROM users WHERE username = 'admin' ORDER BY id ASC LIMIT 1");
            }
            if ($this->tableExists('subjects') && (int) $this->fetchColumn("SELECT COUNT(*) FROM subjects") === 0) {
                $this->insert('subjects', [
                    'organization_id' => 1,
                    'teacher_id' => $defaultTeacherId ?: null,
                    'name' => 'Mathematics',
                    'description' => 'Core math subject',
                    'credit_hours' => 3,
                    'semester' => 'Semester 1',
                    'is_active' => 1
                ]);
            }
            
            $defaultClassId = $this->fetchColumn("SELECT id FROM classes ORDER BY id ASC LIMIT 1");
            $studentId = $this->fetchColumn("SELECT id FROM students WHERE student_code = 'ST001' LIMIT 1");
            if ($defaultClassId && $studentId) {
                $enrollment = $this->fetchRow(
                    "SELECT id FROM class_students WHERE class_id = ? AND student_id = ? LIMIT 1",
                    [$defaultClassId, $studentId]
                );
                if (!$enrollment) {
                    $this->insert('class_students', [
                        'class_id' => $defaultClassId,
                        'student_id' => $studentId,
                        'status' => 'active'
                    ]);
                }
            }
            
            $adminId = $this->fetchColumn("SELECT id FROM users WHERE username = 'admin' LIMIT 1") ?: 1;
            $defaultTemplateId = $this->fetchColumn(
                "SELECT id FROM scorecard_templates WHERE organization_id = 1 AND is_default = 1 LIMIT 1"
            );
            if (!$defaultTemplateId) {
                $defaultTemplateId = $this->insert('scorecard_templates', [
                    'organization_id' => 1,
                    'name' => 'Default Template',
                    'description' => 'Default scoring template',
                    'is_default' => 1,
                    'is_active' => 1,
                    'created_by' => $adminId
                ]);
            }
            $this->ensureDefaultScorecardMetrics($defaultTemplateId);
            
            if (!$this->indexExists('classes', 'idx_classes_org')) {
                $this->safeExec("ALTER TABLE classes ADD INDEX idx_classes_org (organization_id)");
            }
            if (!$this->indexExists('grades', 'idx_grades_student')) {
                $this->safeExec("ALTER TABLE grades ADD INDEX idx_grades_student (student_id)");
            }
            if (!$this->indexExists('project_scores', 'idx_project_scores_project')) {
                $this->safeExec("ALTER TABLE project_scores ADD INDEX idx_project_scores_project (project_id)");
            }
            
        } catch (Exception $e) {
            error_log("Error ensuring tables: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    // Prepare and execute query
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query error: " . $e->getMessage());
            throw new Exception("Database query failed: " . $e->getMessage());
        }
    }
    
    // Fetch single row
    public function fetchRow($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    // Fetch all rows
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    // Fetch single column value
    public function fetchColumn($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn();
    }
    
    // Insert and return last insert ID
    public function insert($table, $data) {
        $fields = array_keys($data);
        $values = array_values($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO {$table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->query($sql, $values);
        return $this->pdo->lastInsertId();
    }
    
    // Update and return affected rows
    public function update($table, $data, $where, $whereParams = []) {
        $set = [];
        foreach (array_keys($data) as $field) {
            $set[] = "{$field} = ?";
        }
        $values = array_values($data);
        
        $sql = "UPDATE {$table} SET " . implode(', ', $set) . " WHERE {$where}";
        
        $stmt = $this->query($sql, array_merge($values, $whereParams));
        return $stmt->rowCount();
    }
    
    // Delete and return affected rows
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    // Get last insert ID
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    // Get count
    public function count($table, $where = '', $params = []) {
        $sql = "SELECT COUNT(*) FROM {$table}";
        if (!empty($where)) {
            $sql .= " WHERE {$where}";
        }
        return $this->fetchColumn($sql, $params);
    }
}

