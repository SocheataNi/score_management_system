<?php
/**
 * Subject Model
 * Handles subject-related database operations
 */

class Subject {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getAll($organizationId, $teacherId = null) {
        $sql = "SELECT s.*, u.full_name as teacher_name, u.username as teacher_username
                FROM subjects s
                LEFT JOIN users u ON s.teacher_id = u.id
                WHERE s.organization_id = ? AND s.is_active = 1";
        $params = [$organizationId];
        
        if ($teacherId) {
            $sql .= " AND s.teacher_id = ?";
            $params[] = $teacherId;
        }
        
        $sql .= " ORDER BY s.name";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getById($id, $organizationId = null) {
        $sql = "SELECT s.*, u.full_name as teacher_name, u.username as teacher_username
                FROM subjects s
                LEFT JOIN users u ON s.teacher_id = u.id
                WHERE s.id = ?";
        $params = [$id];
        
        if ($organizationId) {
            $sql .= " AND s.organization_id = ?";
            $params[] = $organizationId;
        }
        
        return $this->db->fetchRow($sql, $params);
    }
    
    public function create($data) {
        if (empty($data['name'])) {
            throw new Exception('Subject name is required');
        }
        
        return $this->db->insert('subjects', $data);
    }
    
    public function update($id, $data) {
        if (isset($data['name']) && trim($data['name']) === '') {
            throw new Exception('Subject name is required');
        }
        
        return $this->db->update('subjects', $data, 'id = ?', [$id]);
    }
    
    public function delete($id) {
        return $this->db->update('subjects', ['is_active' => 0], 'id = ?', [$id]);
    }
    
    public function getCount($organizationId, $teacherId = null) {
        $sql = "SELECT COUNT(*) as total FROM subjects WHERE organization_id = ? AND is_active = 1";
        $params = [$organizationId];
        
        if ($teacherId) {
            $sql .= " AND teacher_id = ?";
            $params[] = $teacherId;
        }
        
        $result = $this->db->fetchRow($sql, $params);
        return (int) ($result['total'] ?? 0);
    }
}
