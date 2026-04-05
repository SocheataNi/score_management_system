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
        
        // Check if it's a student (by student_code) - check first before regex
        if ($this->isStudentByCode($username)) {
            return $this->loginStudent($username, $password);
        }
        
        // Check if it's a teacher
        if ($this->isTeacher($username)) {
            return $this->loginTeacher($username, $password);
        }
        
        // Default login (admin, pm_owner, etc.)
        return $this->loginDefault($username, $password);
    }
    
    private function isStudentByCode($username) {
        // Accept any student_code format (STU001, 001, etc.)
        $student = $this->db->fetchRow(
            "SELECT s.* FROM students s WHERE (s.student_code = ? OR s.student_code = ?) AND s.is_active = 1",
            [$username, strtoupper($username)]
        );
        return !empty($student);
    }
    
    private function isTeacher($username) {
        $teacher = $this->db->fetchRow(
            "SELECT u.* FROM users u WHERE u.username = ? AND u.role = 'teacher' AND u.is_active = 1",
            [$username]
        );
        return !empty($teacher);
    }
    
    private function loginStudent($studentCode, $password) {
        // Use Student class for authentication
        require_once __DIR__ . '/Student.php';
        $studentModel = new Student();
        
        $student = $studentModel->verifyPassword($studentCode, $password);
        
        if (!$student) {
            return false;
        }
        
        // For students, we use the students table directly - don't create user record
        // This avoids issues with the users table role ENUM
        $_SESSION['user_id'] = $student['id'];
        $_SESSION['username'] = $student['student_code'];
        $_SESSION['full_name'] = $student['first_name'] . ' ' . $student['last_name'];
        $_SESSION['role'] = 'student';
        $_SESSION['student_id'] = $student['id'];
        $_SESSION['organization_id'] = $student['organization_id'];
        return true;
    }
    
    private function loginTeacher($identifier, $password) {
        // Validate input - username/department should be alphanumeric
        if (!preg_match('/^[a-zA-Z0-9_\s]+$/', $identifier)) {
            return false;
        }
        
        // Teacher can login with username or subject/department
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
            $_SESSION['organization_id'] = $user['organization_id'] ?? 1;
            return true;
        }
        
        return false;
    }
    
    private function loginParent($identifier, $password) {
        // Parent login with student_code and parent name
        $parts = explode(':', $identifier);
        if (count($parts) !== 2) return false;
        
        $studentCode = trim($parts[0]);
        $parentName = trim($parts[1]);
        
        // Validate input
        if (empty($studentCode) || empty($parentName)) return false;
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $studentCode)) return false;
        
        $student = $this->db->fetchRow(
            "SELECT s.* FROM students s WHERE s.student_code = ? AND s.is_active = 1",
            [$studentCode]
        );
        
        if (!$student) return false;
        
        // Check if parent name matches guardian
        if (strtolower($student['guardian_name']) !== strtolower($parentName)) return false;
        
        // Parent must use existing user account - require pre-registration
        // Look for user with role='parent' linked to this student
        $user = $this->db->fetchRow(
            "SELECT u.* FROM users u 
             WHERE u.role = 'parent' AND u.is_active = 1 
             AND u.email LIKE ?",
            ['%parent_' . $studentCode . '%']
        );
        
        if (!$user) {
            // Parent account doesn't exist - deny login
            error_log("Parent login attempt failed: no account for student $studentCode");
            return false;
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) return false;

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['student_id'] = $student['id'];
        $_SESSION['organization_id'] = $student['organization_id'] ?? 1;
        return true;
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
            $_SESSION['organization_id'] = $user['organization_id'] ?? $_SESSION['organization_id'] ?? 1;
            return true;
        }
        
        return false;
    }
    
    public function logout() {
        session_destroy();
    }
    
    public function getCurrentUser() {
        if (!isLoggedIn()) return null;
        
        if (($_SESSION['role'] ?? '') === 'student') {
            $student = $this->db->fetchRow(
                "SELECT id, student_code, first_name, last_name, email, phone, avatar, organization_id
                 FROM students
                 WHERE id = ? AND is_active = 1",
                [$_SESSION['student_id'] ?? $_SESSION['user_id']]
            );
            
            if (!$student) {
                return null;
            }
            
            return [
                'id' => $student['id'],
                'username' => $student['student_code'],
                'full_name' => trim($student['first_name'] . ' ' . $student['last_name']),
                'email' => $student['email'],
                'phone' => $student['phone'] ?? '',
                'department' => null,
                'role' => 'student',
                'avatar' => $student['avatar'] ?? null,
                'organization_id' => $student['organization_id']
            ];
        }
        
        return $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
    }
    
    public function getAll($organizationId = null) {
        $sql = "SELECT * FROM users WHERE is_active = 1";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY full_name";
        
        return $this->db->fetchAll($sql, $params);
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
        if (($_SESSION['role'] ?? '') === 'student') {
            require_once __DIR__ . '/Student.php';
            $studentModel = new Student();
            return $studentModel->changePassword($_SESSION['student_id'] ?? $userId, $oldPassword, $newPassword);
        }
        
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
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $isStudent = (($_SESSION['role'] ?? '') === 'student');
            $currentRecord = $isStudent
                ? $this->db->fetchRow("SELECT avatar FROM students WHERE id = ?", [$_SESSION['student_id'] ?? $userId])
                : $this->getById($userId);
            
            if (!empty($currentRecord['avatar'])) {
                $oldFile = $uploadDir . basename($currentRecord['avatar']);
                if (file_exists($oldFile)) unlink($oldFile);
            }
            
            if ($isStudent) {
                $this->db->update('students', ['avatar' => $filename], 'id = ?', [$_SESSION['student_id'] ?? $userId]);
            } else {
                $this->update($userId, ['avatar' => $filename]);
            }
            
            return $filename;
        }
        return false;
    }
    
    /**
     * Get users by role
     */
    public function getByRole($organizationId = null, $role = null) {
        if ($role === null) {
            $role = $organizationId;
            $organizationId = null;
        }
        
        $sql = "SELECT * FROM users WHERE role = ? AND is_active = 1";
        $params = [$role];
        
        if ($organizationId) {
            $sql .= " AND organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY full_name";
        return $this->db->fetchAll($sql, $params);
    }

    public function getTeachers($organizationId, $search = '') {
        $sql = "SELECT u.*,
                       (
                           SELECT COUNT(*)
                           FROM classes c
                           WHERE c.teacher_id = u.id
                             AND (c.is_active = 1 OR c.is_active IS NULL)
                       ) AS class_count,
                       (
                           SELECT COUNT(*)
                           FROM subjects s
                           WHERE s.teacher_id = u.id
                             AND (s.is_active = 1 OR s.is_active IS NULL)
                       ) AS subject_count
                FROM users u
                WHERE u.role = 'teacher'
                  AND u.is_active = 1
                  AND u.organization_id = ?";
        $params = [$organizationId];

        if ($search !== '') {
            $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR COALESCE(u.department, '') LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }

        $sql .= " ORDER BY u.full_name";

        return $this->db->fetchAll($sql, $params);
    }

    public function getTeacherById($id, $organizationId = null) {
        $sql = "SELECT u.*,
                       (
                           SELECT COUNT(*)
                           FROM classes c
                           WHERE c.teacher_id = u.id
                             AND (c.is_active = 1 OR c.is_active IS NULL)
                       ) AS class_count,
                       (
                           SELECT COUNT(*)
                           FROM subjects s
                           WHERE s.teacher_id = u.id
                             AND (s.is_active = 1 OR s.is_active IS NULL)
                       ) AS subject_count
                FROM users u
                WHERE u.id = ?
                  AND u.role = 'teacher'
                  AND u.is_active = 1";
        $params = [$id];

        if ($organizationId !== null) {
            $sql .= " AND u.organization_id = ?";
            $params[] = $organizationId;
        }

        return $this->db->fetchRow($sql, $params);
    }

    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT id FROM users WHERE username = ?";
        $params = [$username];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return !empty($this->db->fetchRow($sql, $params));
    }

    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $params = [$email];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return !empty($this->db->fetchRow($sql, $params));
    }

    public function deactivate($id) {
        return $this->db->update('users', ['is_active' => 0], 'id = ?', [$id]);
    }
}
