<?php
/**
 * Attendance Model
 * Handles student attendance tracking
 */

class Attendance {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Check if attendance table exists
     */
    private function tableExists() {
        try {
            $result = $this->db->fetchRow("SHOW TABLES LIKE 'attendance'");
            return !empty($result);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Record attendance for a student
     */
    public function record($data) {
        if (!$this->tableExists()) return false;
        // Check if attendance already exists for this date
        $existing = $this->db->fetchRow(
            "SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND date = ?",
            [$data['student_id'], $data['class_id'], $data['date']]
        );
        
        if ($existing) {
            return $this->db->update(
                'attendance',
                ['status' => $data['status'], 'notes' => $data['notes'] ?? null, 'recorded_by' => $data['recorded_by']],
                'id = ?',
                [$existing['id']]
            );
        }
        
        return $this->db->insert('attendance', $data);
    }
    
    /**
     * Bulk record attendance for a class
     */
    public function bulkRecord($classId, $date, $records, $recordedBy) {
        foreach ($records as $studentId => $status) {
            $this->record([
                'student_id' => $studentId,
                'class_id' => $classId,
                'date' => $date,
                'status' => $status,
                'recorded_by' => $recordedBy
            ]);
        }
        return true;
    }
    
    /**
     * Get attendance for a student
     */
    public function getByStudent($studentId, $classId = null) {
        $sql = "SELECT a.*, c.name as class_name, c.code as class_code 
                FROM attendance a 
                LEFT JOIN classes c ON a.class_id = c.id 
                WHERE a.student_id = ?";
        $params = [$studentId];
        
        if ($classId) {
            $sql .= " AND a.class_id = ?";
            $params[] = $classId;
        }
        
        $sql .= " ORDER BY a.date DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get attendance for a class
     */
    public function getByClass($classId, $startDate = null, $endDate = null) {
        $sql = "SELECT a.*, s.student_code, s.first_name, s.last_name 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                WHERE a.class_id = ?";
        $params = [$classId];
        
        if ($startDate) {
            $sql .= " AND a.date >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $sql .= " AND a.date <= ?";
            $params[] = $endDate;
        }
        
        $sql .= " ORDER BY a.date DESC, s.last_name";
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get attendance summary for a student
     */
    public function getStudentSummary($studentId, $classId = null) {
        $sql = "SELECT 
                    class_id,
                    COUNT(*) as total_days,
                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                    SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused
                FROM attendance 
                WHERE student_id = ?";
        $params = [$studentId];
        
        if ($classId) {
            $sql .= " AND class_id = ?";
            $params[] = $classId;
        }
        
        $sql .= " GROUP BY class_id";
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get attendance percentage for a student
     */
    public function getAttendancePercentage($studentId, $classId = null) {
        $summary = $this->getStudentSummary($studentId, $classId);
        
        if (empty($summary)) return null;
        
        foreach ($summary as $s) {
            $total = $s['present'] + $s['absent'] + $s['late'] + $s['excused'];
            $presentCount = $s['present'] + $s['late']; // Late counts as present
            $s['percentage'] = $total > 0 ? round(($presentCount / $total) * 100, 1) : 0;
        }
        
        return $classId ? $summary[0] : $summary;
    }
    
    /**
     * Get students with low attendance
     */
    public function getLowAttendance($organizationId, $threshold = 75) {
        return $this->db->fetchAll(
            "SELECT s.*, c.name as class_name, 
                    COUNT(a.id) as total_days,
                    SUM(CASE WHEN a.status = 'present' OR a.status = 'late' THEN 1 ELSE 0 END) as present_days,
                    ROUND((SUM(CASE WHEN a.status = 'present' OR a.status = 'late' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 1) as attendance_pct
             FROM attendance a
             JOIN students s ON a.student_id = s.id
             LEFT JOIN classes c ON a.class_id = c.id
             WHERE s.organization_id = ?
             GROUP BY a.student_id, a.class_id
             HAVING attendance_pct < ?
             ORDER BY attendance_pct ASC",
            [$organizationId, $threshold]
        );
    }
    
    /**
     * Get all students in a class with their attendance status for a specific date
     */
    public function getClassAttendanceForDate($classId, $date) {
        $students = $this->db->fetchAll(
            "SELECT s.id, s.student_code, s.first_name, s.last_name, a.status as attendance_status, a.id as attendance_id
             FROM students s
             JOIN class_students cs ON s.id = cs.student_id AND cs.class_id = ?
             LEFT JOIN attendance a ON s.id = a.student_id AND a.class_id = ? AND a.date = ?
             WHERE cs.status = 'active' AND s.is_active = 1
             ORDER BY s.last_name, s.first_name",
            [$classId, $classId, $date]
        );
        return $students;
    }
    
    /**
     * Delete attendance record
     */
    public function delete($id) {
        return $this->db->delete('attendance', 'id = ?', [$id]);
    }
    
    /**
     * Get today's attendance summary for organization
     */
    public function getTodayAttendance($organizationId) {
        $today = date('Y-m-d');
        
        $sql = "SELECT 
                    COUNT(*) as total_records,
                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present,
                    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent,
                    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late,
                    SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused
                FROM attendance a
                JOIN students s ON a.student_id = s.id
                WHERE a.date = ? AND s.organization_id = ?";
        
        $result = $this->db->fetchRow($sql, [$today, $organizationId]);
        
        if (!$result || $result['total_records'] == 0) {
            return ['present_pct' => 'N/A', 'total' => 0];
        }
        
        $presentCount = ($result['present'] ?? 0) + ($result['late'] ?? 0);
        $total = $result['total_records'];
        $presentPct = round(($presentCount / $total) * 100, 1);
        
        return [
            'present_pct' => $presentPct,
            'present' => $result['present'] ?? 0,
            'absent' => $result['absent'] ?? 0,
            'late' => $result['late'] ?? 0,
            'excused' => $result['excused'] ?? 0,
            'total' => $total
        ];
    }
}
