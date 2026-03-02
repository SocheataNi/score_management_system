<?php
/**
 * Reset Admin Password Script
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Reset Admin Password</h1>";

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '123456';
$db_name = 'score_system';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Generate new password hash
    $password = 'admin123';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
    $stmt->execute();
    
    if ($stmt->fetch()) {
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
        $stmt->execute([$hash]);
        echo "<p style='color:green'>✓ Admin password updated</p>";
    } else {
        // Create new admin
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute(['admin', 'admin@scoresystem.com', $hash, 'System Administrator', 'admin']);
        echo "<p style='color:green'>✓ Admin user created</p>";
    }
    
    echo "<p>Username: <strong>admin</strong></p>";
    echo "<p>Password: <strong>admin123</strong></p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>
