<?php
/**
 * Upgrade script to add password_hash to students table
 * Run this script to enable student login functionality
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';

echo "<h1>Upgrading Student Login System...</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Fix: Add 'student' and 'parent' to users.role ENUM if not exists
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'pm_owner', 'team_member', 'leadership', 'auditor', 'teacher', 'student', 'parent') DEFAULT 'team_member'");
        echo "<p style='color:green'>✓ Updated users.role ENUM</p>";
    } catch (PDOException $e) {
        // Ignore if already updated
    }
    
    // Check if password_hash column exists
    $stmt = $pdo->query("DESCRIBE students");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('password_hash', $columns)) {
        // Add the column as nullable first (to handle existing rows)
        $pdo->exec("ALTER TABLE students ADD COLUMN password_hash VARCHAR(255) DEFAULT NULL AFTER student_code");
        echo "<p style='color:green'>✓ Added password_hash column to students table</p>";
        
        // Update existing students with default password hash - student_code + '123'
        $stmt = $pdo->query("SELECT id, student_code FROM students WHERE password_hash IS NULL OR password_hash = ''");
        $studentsWithoutPassword = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($studentsWithoutPassword as $student) {
            $defaultPassword = $student['student_code'] . '123';
            $passwordHash = password_hash($defaultPassword, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE students SET password_hash = ? WHERE id = ?");
            $updateStmt->execute([$passwordHash, $student['id']]);
        }
        echo "<p style='color:green'>✓ Set default password for all existing students (default: [student_code]123, must change on first login)</p>";
    } else {
        echo "<p style='color:blue'>ℹ password_hash column already exists</p>";
    }
    
    // Add must_change_password column if not exists
    if (!in_array('must_change_password', $columns)) {
        $pdo->exec("ALTER TABLE students ADD COLUMN must_change_password BOOLEAN DEFAULT TRUE AFTER password_hash");
        echo "<p style='color:green'>✓ Added must_change_password column</p>";
    }
    
    // Check if there are any students
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        // Create sample students for testing
        $sampleStudents = [
            ['student_code' => 'STU001', 'first_name' => 'John', 'last_name' => 'Smith', 'email' => 'john.smith@school.com'],
            ['student_code' => 'STU002', 'first_name' => 'Sarah', 'last_name' => 'Johnson', 'email' => 'sarah.johnson@school.com'],
            ['student_code' => 'STU003', 'first_name' => 'Michael', 'last_name' => 'Brown', 'email' => 'michael.brown@school.com']
        ];
        
        foreach ($sampleStudents as $student) {
            $studentCode = $student['student_code'];
            $passwordHash = password_hash($studentCode . '123', PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO students (organization_id, student_code, password_hash, first_name, last_name, email, is_active) 
                VALUES (1, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([
                $student['student_code'],
                $passwordHash,
                $student['first_name'],
                $student['last_name'],
                $student['email']
            ]);
        }
        
        echo "<p style='color:green'>✓ Created " . count($sampleStudents) . " sample students</p>";
    }
    
    echo "<h3>Student Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>STU001</strong> - Password: <code>STU001123</code></li>";
    echo "<li><strong>STU002</strong> - Password: <code>STU002123</code></li>";
    echo "<li><strong>STU003</strong> - Password: <code>STU003123</code></li>";
    echo "</ul>";
    
    echo "<p><a href='index.php?page=login' class='btn btn-primary'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>
