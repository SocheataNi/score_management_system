<?php
/**
 * Setup script to add student and class tables
 * Run this file once to add the new tables to the database
 */

require_once 'config/config.php';

echo "<h2>Setting up Student and Class tables...</h2>";

$db = Database::getInstance();

// Create classes table
$sql = "CREATE TABLE IF NOT EXISTS classes (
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
)";

try {
    $db->execute($sql);
    echo "<p style='color:green'>✓ Classes table created</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Classes table error: " . $e->getMessage() . "</p>";
}

// Create students table
$sql = "CREATE TABLE IF NOT EXISTS students (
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
)";

try {
    $db->execute($sql);
    echo "<p style='color:green'>✓ Students table created</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Students table error: " . $e->getMessage() . "</p>";
}

// Create class_students junction table
$sql = "CREATE TABLE IF NOT EXISTS class_students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_class_student (class_id, student_id)
)";

try {
    $db->execute($sql);
    echo "<p style='color:green'>✓ Class_students table created</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Class_students table error: " . $e->getMessage() . "</p>";
}

echo "<h3>Setup complete!</h3>";
echo "<p>You can now:</p>";
echo "<ul>";
echo "<li><a href='?page=classes'>Go to Classes</a></li>";
echo "<li><a href='?page=students'>Go to Students</a></li>";
echo "</ul>";
?>
