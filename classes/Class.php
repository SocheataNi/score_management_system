<?php
/**
 * Class Model (Improved Version)
 * Handles class-related database operations
 */

class ClassModel {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all classes
     */
    public function getAll($organizationId = null) {
        $sql = "SELECT c.*, u.full_name as teacher_name 
                FROM classes c 
                LEFT JOIN users u ON c.teacher_id = u.id 
                WHERE c.is_active = 1";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND c.organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY c.name";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get class by ID
     */
    public function getById($id) {
        return $this->db->fetchRow(
            "SELECT c.*, u.full_name as teacher_name 
             FROM classes c 
             LEFT JOIN users u ON c.teacher_id = u.id 
             WHERE c.id = ? AND c.is_active = 1",
            [$id]
        );
    }
    
    /**
     * Get class by code
     */
    public function getByCode($code) {
        return $this->db->fetchRow(
            "SELECT * FROM classes WHERE code = ? AND is_active = 1",
            [strtoupper(trim($code))]
        );
    }
    
    /**
     * Create new class (with validation)
     */
    public function create($data) {
        // Basic validation
        if (empty($data['name']) || empty($data['code'])) {
            throw new Exception("Class name and code are required");
        }

        // Normalize code
        $data['code'] = strtoupper(trim($data['code']));

        // Check duplicate code
        if ($this->getByCode($data['code'])) {
            throw new Exception("Class code already exists");
        }

        return $this->db->insert('classes', $data);
    }
    
    /**
     * Update class
     */
    public function update($id, $data) {
        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        return $this->db->update('classes', $data, 'id = ?', [$id]);
    }
    
    /**
     * Delete class (soft delete)
     */
    public function delete($id) {
        return $this->db->update(
            'classes', 
            ['is_active' => 0], 
            'id = ?', 
            [$id]
        );
    }
    
    /**
     * Get students in a class
     */
    public function getStudents($classId) {
        return $this->db->fetchAll(
            "SELECT s.*, cs.enrolled_at, cs.status 
             FROM students s 
             JOIN class_students cs ON s.id = cs.student_id 
             WHERE cs.class_id = ? 
               AND cs.status = 'active' 
               AND s.is_active = 1 
             ORDER BY s.last_name, s.first_name",
            [$classId]
        );
    }
    
    /**
     * Check if student already in class
     */
    public function studentExists($classId, $studentId) {
        $result = $this->db->fetchRow(
            "SELECT id FROM class_students 
             WHERE class_id = ? AND student_id = ?",
            [$classId, $studentId]
        );
        return $result ? true : false;
    }
    
    /**
     * Add student to class (optimized)
     */
    public function addStudent($classId, $studentId) {
        $existing = $this->db->fetchRow(
            "SELECT id, status FROM class_students WHERE class_id = ? AND student_id = ?",
            [$classId, $studentId]
        );
        
        if ($existing) {
            if ($existing['status'] === 'active') {
                throw new Exception("Student already in this class");
            }
            
            $this->db->update(
                'class_students',
                ['status' => 'active'],
                'id = ?',
                [$existing['id']]
            );
            
            return $existing['id'];
        }

        $data = [
            'class_id' => $classId,
            'student_id' => $studentId,
            'status' => 'active'
        ];

        return $this->db->insert('class_students', $data);
    }
    
    /**
     * Remove student from class (soft remove)
     */
    public function removeStudent($classId, $studentId) {
        return $this->db->update(
            'class_students',
            ['status' => 'dropped'],
            'class_id = ? AND student_id = ?',
            [$classId, $studentId]
        );
    }
    
    /**
     * Update student status in class
     */
    public function updateStudentStatus($classId, $studentId, $status) {
        return $this->db->update(
            'class_students',
            ['status' => $status],
            'class_id = ? AND student_id = ?',
            [$classId, $studentId]
        );
    }
    
    /**
     * Get class count
     */
    public function getCount($organizationId = null) {
        $sql = "SELECT COUNT(*) as total FROM classes WHERE is_active = 1";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND organization_id = ?";
            $params[] = $organizationId;
        }
        
        $result = $this->db->fetchRow($sql, $params);
        return $result['total'];
    }
    
    /**
     * Get student count in class
     */
    public function getStudentCount($classId) {
        $result = $this->db->fetchRow(
            "SELECT COUNT(*) as total 
             FROM class_students 
             WHERE class_id = ? AND status = 'active'",
            [$classId]
        );
        return $result['total'];
    }
    
    /**
     * Get average score for a class
     */
    public function getAverageScore($classId) {
        $result = $this->db->fetchRow(
            "SELECT AVG((g.score / NULLIF(g.max_score, 0)) * 100) as avg_score 
             FROM grades g 
             WHERE g.class_id = ? AND g.score IS NOT NULL AND g.is_deleted = 0",
            [$classId]
        );

        return $result['avg_score'] !== null 
            ? round($result['avg_score'], 0) 
            : null;
    }
    
    /**
     * Get average scores for all classes
     */
    public function getAverageScores($organizationId) {
        return $this->db->fetchAll(
            "SELECT c.id, c.name, c.code, AVG((g.score / NULLIF(g.max_score, 0)) * 100) as avg_score
             FROM classes c
             LEFT JOIN grades g 
               ON c.id = g.class_id AND g.score IS NOT NULL AND g.is_deleted = 0
             WHERE c.organization_id = ? 
               AND c.is_active = 1
             GROUP BY c.id
             ORDER BY c.name",
            [$organizationId]
        );
    }
}
