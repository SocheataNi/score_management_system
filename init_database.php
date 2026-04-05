<?php
/**
 * Database Initialization Script
 * Creates the database and sets proper password hashes
 * Run this once to set up the system
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'score_system';

try {
    // Connect to MySQL (without database)
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Connected to MySQL server<br>";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created/verified<br>";
    
    // Use the database
    $pdo->exec("USE $db_name");
    
    // Read and execute database.sql
    $sqlFile = __DIR__ . '/database.sql';
    if (!file_exists($sqlFile)) {
        die("Error: database.sql not found!");
    }
    
    $sql = file_get_contents($sqlFile);
    $sql = preg_replace('/--[^\n]*/', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $count = 0;
    foreach ($statements as $statement) {
        if (!empty($statement) && strlen($statement) > 10) {
            try {
                $pdo->exec($statement);
                $count++;
            } catch (Exception $e) {
                // Skip errors for existing tables
            }
        }
    }
    
    echo "✓ Executed $count SQL statements<br>";
    
    // Now fix the password hashes with proper bcrypt
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $studentHash = password_hash('ST001123', PASSWORD_DEFAULT);
    
    $updateAdminStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $updateAdminStmt->execute([$adminHash]);
    
    $updateStudentStmt = $pdo->prepare("UPDATE students SET password_hash = ? WHERE student_code = 'ST001'");
    $updateStudentStmt->execute([$studentHash]);
    
    // Add missing columns to students table if they don't exist
    try {
        $stmt = $pdo->query("DESCRIBE students");
        $columns = array_map(function($row) { return $row['Field']; }, $stmt->fetchAll(PDO::FETCH_ASSOC));
        
        if (!in_array('password_hash', $columns)) {
            $pdo->exec("ALTER TABLE students ADD COLUMN password_hash VARCHAR(255) NULL AFTER guardian_phone");
            echo "✓ Added password_hash column to students<br>";
        }
        
        if (!in_array('is_active', $columns)) {
            $pdo->exec("ALTER TABLE students ADD COLUMN is_active BOOLEAN DEFAULT TRUE");
            echo "✓ Added is_active column to students<br>";
        }
    } catch (Exception $e) {
        // Columns might already exist
    }
    
    echo "<hr>";
    echo "<h3 style='color:green'>✓ Database initialized successfully!</h3>";
    echo "<p><strong>Default Login Credentials:</strong></p>";
    echo "<p style='background:#f0f0f0; padding:10px; border-radius:5px;'>";
    echo "<strong>Admin:</strong><br>";
    echo "Username: <code>admin</code><br>";
    echo "Password: <code>admin123</code><br><br>";
    echo "<strong>Student:</strong><br>";
    echo "Student Code: <code>ST001</code><br>";
    echo "Password: <code>ST001123</code>";
    echo "</p>";
    echo "<p><a href='login.php' class='btn btn-primary' style='padding:10px 20px; background:#4f46e5; color:white; text-decoration:none; border-radius:5px;'>Go to Login</a></p>";
    
} catch (PDOException $e) {
    echo "<h3 style='color:red'>✗ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your MySQL connection settings in this file (lines 13-16)</p>";
}
?>
