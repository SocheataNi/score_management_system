<?php
/**
 * Student Model
 * Handles student-related database operations
 */

class Student {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all students
     */
    public function getAll($organizationId = null) {
        $sql = "SELECT s.*,
                       GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') as class_name,
                       GROUP_CONCAT(DISTINCT c.code ORDER BY c.code SEPARATOR ', ') as class_code
                FROM students s 
                LEFT JOIN class_students cs ON s.id = cs.student_id AND cs.status = 'active'
                LEFT JOIN classes c ON cs.class_id = c.id AND c.is_active = 1
                WHERE s.is_active = 1";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND s.organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " GROUP BY s.id ORDER BY s.last_name, s.first_name";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get student by ID
     */
    public function getById($id) {
        return $this->db->fetchRow("SELECT * FROM students WHERE id = ?", [$id]);
    }
    
    /**
     * Get student by student code
     */
    public function getByCode($studentCode) {
        return $this->db->fetchRow(
            "SELECT * FROM students WHERE student_code = ?",
            [$studentCode]
        );
    }
    
    /**
     * Create new student
     */
    public function create($data) {
        return $this->db->insert('students', $data);
    }
    
    /**
     * Create new student and return the ID
     */
    public function createAndGetId($data) {
        $this->db->insert('students', $data);
        return $this->db->lastInsertId();
    }
    
    /**
     * Update student
     */
    public function update($id, $data) {
        return $this->db->update('students', $data, 'id = ?', [$id]);
    }
    
    /**
     * Delete student (soft delete)
     */
    public function delete($id) {
        return $this->db->update('students', ['is_active' => 0], 'id = ?', [$id]);
    }
    
    /**
     * Get classes for a student
     */
    public function getClasses($studentId) {
        return $this->db->fetchAll(
            "SELECT c.*, cs.enrolled_at, cs.status, u.full_name as teacher_name
             FROM classes c 
             JOIN class_students cs ON c.id = cs.class_id 
             LEFT JOIN users u ON c.teacher_id = u.id
             WHERE cs.student_id = ? AND cs.status = 'active' AND c.is_active = 1 
             ORDER BY c.name",
            [$studentId]
        );
    }
    
    /**
     * Get student count
     */
    public function getCount($organizationId = null) {
        $sql = "SELECT COUNT(*) as total FROM students WHERE is_active = 1";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND organization_id = ?";
            $params[] = $organizationId;
        }
        
        $result = $this->db->fetchRow($sql, $params);
        return $result['total'];
    }
    
    /**
     * Search students
     */
    public function search($query, $organizationId = null) {
        $sql = "SELECT s.*,
                       GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') as class_name,
                       GROUP_CONCAT(DISTINCT c.code ORDER BY c.code SEPARATOR ', ') as class_code
                FROM students s 
                LEFT JOIN class_students cs ON s.id = cs.student_id AND cs.status = 'active'
                LEFT JOIN classes c ON cs.class_id = c.id AND c.is_active = 1
                WHERE s.is_active = 1 
                AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_code LIKE ? OR s.email LIKE ?)";
        $params = ["%$query%", "%$query%", "%$query%", "%$query%"];
        
        if ($organizationId) {
            $sql .= " AND s.organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " GROUP BY s.id ORDER BY s.last_name, s.first_name LIMIT 50";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Set student password
     */
    public function setPassword($studentId, $password) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        return $this->db->update('students', ['password_hash' => $passwordHash], 'id = ?', [$studentId]);
    }
    
    /**
     * Verify student password
     */
    public function verifyPassword($studentCode, $password) {
        $student = $this->getByCode($studentCode);
        
        if (!$student || !$student['is_active']) {
            return false;
        }
        
        // Check if password_hash field exists and has value
        if (empty($student['password_hash'])) {
            return false;
        }
        
        if (password_verify($password, $student['password_hash'])) {
            // Remove sensitive data before returning
            unset($student['password_hash']);
            return $student;
        }
        
        return false;
    }
    
    /**
     * Change student password
     */
    public function changePassword($studentId, $oldPassword, $newPassword) {
        $student = $this->getById($studentId);
        
        if (!$student) {
            return false;
        }
        
        // If no password set, allow change
        if (empty($student['password_hash'])) {
            return $this->setPassword($studentId, $newPassword);
        }
        
        // Verify old password
        if (!password_verify($oldPassword, $student['password_hash'])) {
            return false;
        }
        
        return $this->setPassword($studentId, $newPassword);
    }
}
