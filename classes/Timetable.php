<?php
/**
 * Timetable Model
 * Handles class timetable/schedule database operations
 */

class Timetable {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get timetable for a class
     */
    public function getByClass($classId, $academicYear = null, $semester = null) {
        $sql = "SELECT t.*, u.full_name as teacher_name
                FROM class_timetable t
                LEFT JOIN users u ON t.teacher_id = u.id
                WHERE t.class_id = ? AND t.is_active = 1";
        $params = [$classId];
        
        if ($academicYear) {
            $sql .= " AND t.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND t.semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY FIELD(t.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), t.start_time";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get timetable for a student
     */
    public function getByStudent($studentId, $academicYear = null, $semester = null) {
        $sql = "SELECT t.*, c.name as class_name, c.code as class_code, u.full_name as teacher_name
                FROM class_timetable t
                JOIN classes c ON t.class_id = c.id
                JOIN class_students cs ON c.id = cs.class_id
                LEFT JOIN users u ON t.teacher_id = u.id
                WHERE cs.student_id = ? AND t.is_active = 1 AND cs.status = 'active'";
        $params = [$studentId];
        
        if ($academicYear) {
            $sql .= " AND t.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND t.semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY FIELD(t.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), t.start_time";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get timetable for a teacher
     */
    public function getByTeacher($teacherId, $academicYear = null, $semester = null) {
        $sql = "SELECT t.*, c.name as class_name, c.code as class_code
                FROM class_timetable t
                JOIN classes c ON t.class_id = c.id
                WHERE t.teacher_id = ? AND t.is_active = 1";
        $params = [$teacherId];
        
        if ($academicYear) {
            $sql .= " AND t.academic_year = ?";
            $params[] = $academicYear;
        }
        if ($semester) {
            $sql .= " AND t.semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY FIELD(t.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), t.start_time";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Add timetable entry
     */
    public function create($data) {
        return $this->db->insert('class_timetable', $data);
    }
    
    /**
     * Update timetable entry
     */
    public function update($id, $data) {
        return $this->db->update('class_timetable', $data, 'id = ?', [$id]);
    }
    
    /**
     * Delete timetable entry
     */
    public function delete($id) {
        return $this->db->update('class_timetable', ['is_active' => 0], 'id = ?', [$id]);
    }
    
    /**
     * Get schedule by day for a student
     */
    public function getByDay($studentId, $dayOfWeek, $academicYear = null, $semester = null) {
        $schedule = $this->getByStudent($studentId, $academicYear, $semester);
        return array_filter($schedule, function($s) use ($dayOfWeek) {
            return strtolower($s['day_of_week']) === strtolower($dayOfWeek);
        });
    }
    
    /**
     * Get today's schedule for an organization (all classes)
     */
    public function getTodaySchedule($organizationId, $dayOfWeek) {
        $sql = "SELECT t.*, c.name as class_name, c.code as class_code, u.full_name as teacher_name
                FROM class_timetable t
                JOIN classes c ON t.class_id = c.id
                LEFT JOIN users u ON t.teacher_id = u.id
                WHERE c.organization_id = ? AND t.is_active = 1 
                AND LOWER(t.day_of_week) = LOWER(?)
                ORDER BY t.start_time";
        
        return $this->db->fetchAll($sql, [$organizationId, $dayOfWeek]);
    }
}
