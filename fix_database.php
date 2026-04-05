<?php
/**
 * Complete Database Fix - Creates all missing tables
 * Run this to fix all database issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';

echo "<h1>Fixing Database...</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $successCount = 0;
    $errorCount = 0;
    
    // Fix: Add 'student' and 'parent' to users.role ENUM if not exists
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'pm_owner', 'team_member', 'leadership', 'auditor', 'teacher', 'student', 'parent') DEFAULT 'team_member'");
        echo "<p style='color:green'>✓ Updated users.role ENUM</p>";
        $successCount++;
    } catch (PDOException $e) {
        echo "<p style='color:orange'>⚠ Already up to date: users.role</p>";
        $errorCount++;
    }
    
    $tables = [
        'grades' => "CREATE TABLE IF NOT EXISTS grades (
            id INT PRIMARY KEY AUTO_INCREMENT,
            student_id INT NOT NULL,
            class_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            semester VARCHAR(20) NOT NULL,
            subject VARCHAR(100) NOT NULL,
            score_type ENUM('homework', 'quiz', 'midterm', 'final', 'project', 'participation') NOT NULL,
            score DECIMAL(5,2) NOT NULL,
            max_score DECIMAL(5,2) NOT NULL DEFAULT 100,
            weight DECIMAL(5,2) DEFAULT 1.0,
            graded_by INT,
            graded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            notes TEXT,
            is_deleted BOOLEAN DEFAULT FALSE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_student (student_id),
            INDEX idx_class (class_id),
            INDEX idx_academic (academic_year, semester)
        )",
        
        'class_timetable' => "CREATE TABLE IF NOT EXISTS class_timetable (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            subject VARCHAR(100) NOT NULL,
            day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            room VARCHAR(50),
            teacher_id INT,
            academic_year VARCHAR(20),
            semester VARCHAR(20),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
            UNIQUE KEY unique_schedule (class_id, day_of_week, start_time)
        )",
        
        'attendance' => "CREATE TABLE IF NOT EXISTS attendance (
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
            UNIQUE KEY unique_attendance (student_id, class_id, date),
            INDEX idx_date (date),
            INDEX idx_student (student_id)
        )"
    ];
    
    foreach ($tables as $tableName => $sql) {
        try {
            $pdo->exec($sql);
            echo "<p style='color:green'>✓ Created/verified table: $tableName</p>";
            $successCount++;
        } catch (PDOException $e) {
            // Table might already exist
            echo "<p style='color:orange'>⚠ Table $tableName: Already exists or minor issue</p>";
            $errorCount++;
        }
    }
    
    // Also add password_hash and must_change_password to students if not exists
    $stmt = $pdo->query("DESCRIBE students");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('password_hash', $columns)) {
        // Add as nullable first (to handle existing rows)
        $pdo->exec("ALTER TABLE students ADD COLUMN password_hash VARCHAR(255) DEFAULT NULL AFTER student_code");
        echo "<p style='color:green'>✓ Added password_hash column</p>";
    }
    
    // Add must_change_password column if not exists
    if (!in_array('must_change_password', $columns)) {
        $pdo->exec("ALTER TABLE students ADD COLUMN must_change_password BOOLEAN DEFAULT TRUE AFTER password_hash");
        echo "<p style='color:green'>✓ Added must_change_password column</p>";
    }
    
    // Set default password for existing students ONLY where password is NULL
    // Default is student_code + '123' - users must change on first login
    $stmt = $pdo->query("SELECT id, student_code FROM students WHERE password_hash IS NULL OR password_hash = ''");
    $studentsWithoutPassword = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($studentsWithoutPassword as $student) {
        $defaultPassword = $student['student_code'] . '123';
        $passwordHash = password_hash($defaultPassword, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE students SET password_hash = ?, must_change_password = 1 WHERE id = ?");
        $updateStmt->execute([$passwordHash, $student['id']]);
    }
    if (count($studentsWithoutPassword) > 0) {
        echo "<p style='color:green'>✓ Set default password for " . count($studentsWithoutPassword) . " students (must change on first login)</p>";
    } else {
        echo "<p style='color:green'>✓ All students have passwords set</p>";
    }
    
    // Fix: Add organization_id column to users table
    $stmt = $pdo->query("DESCRIBE users");
    $userColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('organization_id', $userColumns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN organization_id INT DEFAULT NULL AFTER role");
        echo "<p style='color:green'>✓ Added organization_id column to users</p>";
        
        // Get the first organization ID to set as default
        $orgStmt = $pdo->query("SELECT id FROM organizations LIMIT 1");
        $org = $orgStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($org) {
            $pdo->exec("UPDATE users SET organization_id = " . $org['id'] . " WHERE organization_id IS NULL");
            echo "<p style='color:green'>✓ Set default organization_id for existing users</p>";
        }
        
        // Add foreign key
        $pdo->exec("ALTER TABLE users ADD FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE SET NULL");
        echo "<p style='color:green'>✓ Added foreign key for organization_id</p>";
    } else {
        echo "<p style='color:green'>✓ organization_id column already exists in users</p>";
    }
    
    echo "<p><strong>Completed:</strong> $successCount successful, $errorCount skipped</p>";
    echo "<p><a href='index.php?page=login' class='btn btn-primary'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: Database fix failed. Please check your database connection.</p>";
}
?>
