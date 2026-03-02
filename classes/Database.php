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
    
    // Ensure student and class tables exist
    private function ensureTablesExist() {
        try {
            // Check if students table exists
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
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
                )");
            }
            
            // Check if classes table exists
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
            
            // Check if class_students table exists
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

