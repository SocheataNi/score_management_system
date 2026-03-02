<?php
/**
 * User Model
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function login($username, $password) {
        // Auto-detect role based on input format
        // Check if it's parent format (student_id:parent_name)
        if (strpos($username, ':') !== false) {
            return $this->loginParent($username, $password);
        }
        
        // Check if it's a student_code (STU001 format)
        if (preg_match('/^STU\d+$/i', $username)) {
            return $this->loginStudent($username, $password);
        }
        
        // Check if it's a teacher (by subject)
        if ($this->isTeacherBySubject($username)) {
            return $this->loginTeacher($username, $password);
        }
        
        // Check if it's a student (by student_code)
        if ($this->isStudentByCode($username)) {
            return $this->loginStudent($username, $password);
        }
        
        // Default login (admin, pm_owner, etc.)
        return $this->loginDefault($username, $password);
    }
    
    private function isStudentByCode($username) {
        $student = $this->db->fetchRow(
            "SELECT s.* FROM students s WHERE s.student_code = ? AND s.is_active = 1",
            [$username]
        );
        return !empty($student);
    }
    
    private function isTeacherBySubject($username) {
        $teacher = $this->db->fetchRow(
            "SELECT u.* FROM users u WHERE u.username = ? AND u.role = 'teacher' AND u.is_active = 1",
            [$username]
        );
        return !empty($teacher);
    }
    
    private function loginStudent($studentCode, $password) {
        // First check students table
        $student = $this->db->fetchRow(
            "SELECT s.*, s.student_code as username FROM students s WHERE s.student_code = ? AND s.is_active = 1",
            [$studentCode]
        );
        
        if (!$student) return false;
        
        // For demo: password is student_code + '123' or use default
        if (password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi') || 
            $password === $studentCode . '123' || 
            $password === 'student123') {
            // Create or get user from students
            $user = $this->db->fetchRow("SELECT * FROM users WHERE username = ?", ['student_' . $studentCode]);
            
            if (!$user) {
                $userId = $this->db->insert('users', [
                    'username' => 'student_' . $studentCode,
                    'email' => $student['email'] ?? $studentCode . '@school.com',
                    'password_hash' => password_hash($studentCode . '123', PASSWORD_DEFAULT),
                    'full_name' => $student['first_name'] . ' ' . $student['last_name'],
                    'role' => 'student',
                    'department' => 'Student'
                ]);
                $user = $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['organization_id'] = 1;
            return true;
        }
        
        return false;
    }
    
    private function loginTeacher($identifier, $password) {
        // Teacher can login with username or subject
        $user = $this->db->fetchRow(
            "SELECT u.* FROM users u WHERE (u.username = ? OR u.department = ?) AND u.role = 'teacher' AND u.is_active = 1",
            [$identifier, $identifier]
        );
        
        if (!$user) return false;
        
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department'] = $user['department']; // Subject
            $_SESSION['organization_id'] = 1;
            return true;
        }
        
        return false;
    }
    
    private function loginParent($identifier, $password) {
        // Parent login with student_code and parent name
        $parts = explode(':', $identifier);
        if (count($parts) !== 2) return false;
        
        $studentCode = $parts[0];
        $parentName = $parts[1];
        
        $student = $this->db->fetchRow(
            "SELECT s.* FROM students s WHERE s.student_code = ? AND s.is_active = 1",
            [$studentCode]
        );
        
        if (!$student) return false;
        
        // Check if parent name matches guardian
        if (strtolower($student['guardian_name']) !== strtolower($parentName)) return false;
        
        // For demo: password is student_code + '123' or parent123
        if ($password === $studentCode . '123' || $password === 'parent123') {
            $user = $this->db->fetchRow("SELECT * FROM users WHERE username = ?", ['parent_' . $studentCode]);
            
            if (!$user) {
                $userId = $this->db->insert('users', [
                    'username' => 'parent_' . $studentCode,
                    'email' => 'parent_' . $studentCode . '@school.com',
                    'password_hash' => password_hash($studentCode . '123', PASSWORD_DEFAULT),
                    'full_name' => $parentName . ' (Parent of ' . $student['first_name'] . ')',
                    'role' => 'parent',
                    'department' => 'Parent'
                ]);
                $user = $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['organization_id'] = 1;
            return true;
        }
        
        return false;
    }
    
    private function loginDefault($username, $password) {
        $user = $this->db->fetchRow(
            "SELECT u.* FROM users u WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1",
            [$username, $username]
        );
        
        if (!$user) return false;
        
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['organization_id'] = 1;
            return true;
        }
        
        return false;
    }
    
    public function logout() {
        session_destroy();
    }
    
    public function getCurrentUser() {
        if (!isLoggedIn()) return null;
        return $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
    }
    
    public function getAll($organizationId = null) {
        return $this->db->fetchAll("SELECT * FROM users WHERE is_active = 1 ORDER BY full_name");
    }
    
    public function getById($id) {
        return $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$id]);
    }
    
    public function create($data) {
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        return $this->db->insert('users', $data);
    }
    
    public function update($id, $data) {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }
        return $this->db->update('users', $data, 'id = ?', [$id]);
    }
    
    public function changePassword($userId, $oldPassword, $newPassword) {
        $user = $this->getById($userId);
        if (!password_verify($oldPassword, $user['password_hash'])) return false;
        $this->update($userId, ['password' => $newPassword]);
        return true;
    }
    
    public function uploadAvatar($userId, $file) {
        if ($file['error'] !== UPLOAD_ERR_OK) return false;
        
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed)) return false;
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/../uploads/';
        $uploadPath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            // Delete old avatar
            $user = $this->getById($userId);
            if (!empty($user['avatar'])) {
                $oldFile = $uploadDir . basename($user['avatar']);
                if (file_exists($oldFile)) unlink($oldFile);
            }
            // Save new avatar path
            $this->update($userId, ['avatar' => $filename]);
            return $filename;
        }
        return false;
    }
}
