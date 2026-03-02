<?php
/**
 * Database Setup Script - Project Scoring System
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head><title>Setup - Score System</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "<style>body { padding: 40px; background: #f5f5f5; }</style>";
echo "</head><body>";
echo "<div class='container'>";
echo "<div class='row justify-content-center'>";
echo "<div class='col-md-8'>";
echo "<div class='card'>";
echo "<div class='card-header bg-primary text-white'><h4 class='mb-0'>Database Setup - Project Scoring System</h4></div>";
echo "<div class='card-body'>";

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '123456';
$db_name = 'score_system';

try {
    // Try to connect without database first
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p class='text-success'><i class='fas fa-check-circle'></i> Connected to MySQL server</p>";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p class='text-success'><i class='fas fa-check-circle'></i> Database '$db_name' created/verified</p>";
    
    // Select database
    $pdo->exec("USE $db_name");
    
    // Read SQL file
    $sqlFile = dirname(__FILE__) . '/database.sql';
    
    if (!file_exists($sqlFile)) {
        echo "<p class='text-danger'>Error: database.sql file not found!</p>";
    } else {
        $sql = file_get_contents($sqlFile);
        
        // Remove comments
        $sql = preg_replace('/--[^\n]*/', '', $sql);
        
        // Split by semicolon
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        $count = 0;
        foreach ($statements as $statement) {
            if (!empty($statement) && strlen($statement) > 10) {
                try {
                    $pdo->exec($statement);
                    $count++;
                } catch (Exception $e) {
                    // Skip duplicate key errors
                }
            }
        }
        
        echo "<p class='text-success'><i class='fas fa-check-circle'></i> Executed $count SQL statements</p>";
    }
    
    echo "<hr>";
    echo "<h5>Setup Complete!</h5>";
    echo "<div class='alert alert-success'>";
    echo "<p class='mb-1'><strong>Login Credentials:</strong></p>";
    echo "<p class='mb-0'>Username: <code>admin</code></p>";
    echo "<p class='mb-0'>Password: <code>admin123</code></p>";
    echo "</div>";
    echo "<a href='login.php' class='btn btn-primary btn-lg'><i class='fas fa-sign-in-alt'></i> Go to Login</a>";
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h5>Error!</h5>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
    echo "<p>Please check your MySQL settings in <code>config/config.php</code></p>";
}

echo "</div>";
echo "</div>";
echo "</div>";
echo "</div>";
echo "</div>";
echo "</body></html>";
