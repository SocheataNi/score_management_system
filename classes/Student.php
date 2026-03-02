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
        $sql = "SELECT * FROM students WHERE is_active = 1";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY last_name, first_name";
        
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
            "SELECT c.*, cs.enrolled_at, cs.status 
             FROM classes c 
             JOIN class_students cs ON c.id = cs.class_id 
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
        $sql = "SELECT * FROM students 
                WHERE is_active = 1 
                AND (first_name LIKE ? OR last_name LIKE ? OR student_code LIKE ? OR email LIKE ?)";
        $params = ["%$query%", "%$query%", "%$query%", "%$query%"];
        
        if ($organizationId) {
            $sql .= " AND organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY last_name, first_name LIMIT 50";
        
        return $this->db->fetchAll($sql, $params);
    }
}
