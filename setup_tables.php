<?php
/**
 * Quick Database Setup
 * Run this file once in your browser: http://localhost/Score_system/setup_tables.php
 */

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'score_system';

try {
    // Step 1: Connect to MySQL
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color:green'>✓ Connected to MySQL</p>";
    
    // Step 2: Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p style='color:green'>✓ Database created</p>";
    
    // Step 3: Use the database
    $pdo->exec("USE $db_name");
    
    // Step 4: Create organizations table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS organizations (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) UNIQUE NOT NULL,
            description TEXT,
            logo VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "<p style='color:green'>✓ Organizations table created</p>";
    
    // Step 5: Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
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
        )
    ");
    echo "<p style='color:green'>✓ Users table created</p>";
    
    // Step 6: Create students table
    $pdo->exec("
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
            password_hash VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
        )
    ");
    echo "<p style='color:green'>✓ Students table created</p>";
    
    // Step 7: Create classes table
    $pdo->exec("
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
        )
    ");
    echo "<p style='color:green'>✓ Classes table created</p>";
    
    // Step 8: Create other required tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS projects (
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
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS grades (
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
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_students (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            student_id INT NOT NULL,
            enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            UNIQUE KEY unique_class_student (class_id, student_id)
        )
    ");
    
    echo "<p style='color:green'>✓ Additional tables created</p>";
    
    // Step 9: Insert sample organization
    $pdo->exec("INSERT IGNORE INTO organizations (id, name, code) VALUES (1, 'Default Org', 'ORG1')");
    echo "<p style='color:green'>✓ Added default organization</p>";
    
    // Step 10: Create admin user with password hash for "admin123"
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("DELETE FROM users WHERE username = 'admin'");
    $stmt->execute();
    
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, organization_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@example.com', $adminHash, 'Administrator', 'admin', 1, 1]);
    echo "<p style='color:green'>✓ Admin user created (username: admin, password: admin123)</p>";
    
    // Step 11: Create sample student with password hash for "ST001123"
    $studentHash = password_hash('ST001123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("DELETE FROM students WHERE student_code = 'ST001'");
    $stmt->execute();
    
    $stmt = $pdo->prepare("INSERT INTO students (organization_id, student_code, first_name, last_name, password_hash, is_active, guardian_name) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([1, 'ST001', 'John', 'Doe', $studentHash, 1, 'Jane Doe']);
    echo "<p style='color:green'>✓ Sample student created (code: ST001, password: ST001123)</p>";
    
    echo "<hr>";
    echo "<h2 style='color:green'>✓ Database Setup Complete!</h2>";
    echo "<h3>Login Credentials:</h3>";
    echo "<div style='background:#f0f0f0; padding:15px; border-radius:5px; margin:10px 0;'>";
    echo "<p><strong>Admin Login:</strong><br>";
    echo "Username: <code>admin</code><br>";
    echo "Password: <code>admin123</code></p>";
    echo "<p><strong>Student Login:</strong><br>";
    echo "Student Code: <code>ST001</code><br>";
    echo "Password: <code>ST001123</code></p>";
    echo "</div>";
    echo "<p><a href='login.php' style='background:#4f46e5; color:white; padding:10px 20px; text-decoration:none; border-radius:5px; display:inline-block;'>Go to Login</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color:red'>✗ Error: " . $e->getMessage() . "</h2>";
    echo "<p>Check that your MySQL server is running and credentials are correct:</p>";
    echo "<pre>Host: $db_host\nUser: $db_user\nPassword: (set to $db_pass)\n</pre>";
}
?>
