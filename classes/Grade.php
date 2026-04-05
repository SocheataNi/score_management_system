<?php
/**
 * Grade Model
 * Handles grade-related database operations
 */

class Grade {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get grades for a student
     */
    public function getByStudent($studentId, $academicYear = null, $semester = null) {
        $sql = "SELECT g.*, c.name as class_name, c.code as class_code, 
                       s.first_name, s.last_name, s.student_code
                FROM grades g
                LEFT JOIN classes c ON g.class_id = c.id
                LEFT JOIN students s ON g.student_id = s.id
                WHERE g.student_id = ? AND g.is_deleted = 0";
        $params = [$studentId];
        
        if ($academicYear) {
            $sql .= " AND g.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND g.semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY g.graded_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get grades summary for a student (by subject)
     */
    public function getStudentSummary($studentId) {
        $sql = "SELECT 
                    g.subject,
                    c.name as class_name,
                    SUM(((g.score / NULLIF(g.max_score, 0)) * 100) * g.weight) / NULLIF(SUM(g.weight), 0) as avg_score,
                    COUNT(g.id) as total_grades,
                    MAX(g.graded_at) as last_graded
                FROM grades g
                LEFT JOIN classes c ON g.class_id = c.id
                WHERE g.student_id = ? AND g.is_deleted = 0
                GROUP BY g.subject, g.class_id
                ORDER BY g.subject";
        
        return $this->db->fetchAll($sql, [$studentId]);
    }
    
    /**
     * Get overall GPA for a student
     */
    public function getGPA($studentId, $academicYear = null, $semester = null) {
        $sql = "SELECT 
                    SUM(((g.score / NULLIF(g.max_score, 0)) * 100) * g.weight) / NULLIF(SUM(g.weight), 0) as gpa
                FROM grades g
                WHERE g.student_id = ? AND g.is_deleted = 0";
        $params = [$studentId];
        
        if ($academicYear) {
            $sql .= " AND g.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND g.semester = ?";
            $params[] = $semester;
        }
        
        $result = $this->db->fetchRow($sql, $params);
        return $result['gpa'] ?? 0;
    }
    
    /**
     * Add a grade
     */
    public function create($data) {
        return $this->db->insert('grades', $data);
    }

    /**
     * Get a single grade by ID
     */
    public function getById($id, $organizationId = null) {
        $sql = "SELECT g.*, s.organization_id, s.first_name, s.last_name, s.student_code,
                       c.name as class_name, c.code as class_code
                FROM grades g
                JOIN students s ON g.student_id = s.id
                LEFT JOIN classes c ON g.class_id = c.id
                WHERE g.id = ? AND g.is_deleted = 0";
        $params = [$id];

        if ($organizationId !== null) {
            $sql .= " AND s.organization_id = ?";
            $params[] = $organizationId;
        }

        return $this->db->fetchRow($sql, $params);
    }
    
    /**
     * Update a grade
     */
    public function update($id, $data) {
        return $this->db->update('grades', $data, 'id = ?', [$id]);
    }
    
    /**
     * Delete a grade (soft delete)
     */
    public function delete($id) {
        // Soft delete - mark as deleted rather than removing
        return $this->db->update('grades', ['is_deleted' => 1], 'id = ?', [$id]);
    }
    
    /**
     * Get grades by class
     */
    public function getByClass($classId, $academicYear = null, $semester = null) {
        $sql = "SELECT g.*, s.first_name, s.last_name, s.student_code
                FROM grades g
                LEFT JOIN students s ON g.student_id = s.id
                WHERE g.class_id = ? AND g.is_deleted = 0";
        $params = [$classId];
        
        if ($academicYear) {
            $sql .= " AND g.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND g.semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY s.last_name, s.first_name";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get grades across an organization
     */
    public function getByOrganization($organizationId, $academicYear = null, $semester = null) {
        $sql = "SELECT g.*, s.first_name, s.last_name, s.student_code, c.name as class_name, c.code as class_code
                FROM grades g
                JOIN students s ON g.student_id = s.id
                LEFT JOIN classes c ON g.class_id = c.id
                WHERE s.organization_id = ? AND g.is_deleted = 0";
        $params = [$organizationId];
        
        if ($academicYear) {
            $sql .= " AND g.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND g.semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY g.graded_at DESC, s.last_name, s.first_name";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get recent grades across an organization
     */
    public function getRecentByOrganization($organizationId, $limit = 10, $academicYear = null, $semester = null) {
        $limit = max(1, (int) $limit);

        $sql = "SELECT g.*, s.first_name, s.last_name, s.student_code, c.name as class_name, c.code as class_code
                FROM grades g
                JOIN students s ON g.student_id = s.id
                LEFT JOIN classes c ON g.class_id = c.id
                WHERE s.organization_id = ? AND g.is_deleted = 0";
        $params = [$organizationId];

        if ($academicYear) {
            $sql .= " AND g.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND g.semester = ?";
            $params[] = $semester;
        }

        $sql .= " ORDER BY g.graded_at DESC, g.id DESC LIMIT {$limit}";

        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get grade categories for a class
     */
    public function getCategories($classId) {
        return $this->db->fetchAll(
            "SELECT * FROM grade_categories WHERE class_id = ? AND is_active = 1",
            [$classId]
        );
    }
    
    /**
     * Add grade category
     */
    public function createCategory($data) {
        return $this->db->insert('grade_categories', $data);
    }
}
