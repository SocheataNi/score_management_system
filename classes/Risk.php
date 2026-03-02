<?php
/**
 * Risk Model
 */

class Risk {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getByProject($projectId) {
        return $this->db->fetchAll(
            "SELECT r.*, u.full_name as owner_name FROM risks r LEFT JOIN users u ON r.owner_id = u.id WHERE r.project_id = ? ORDER BY CASE r.severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 END, r.created_at DESC",
            [$projectId]
        );
    }
    
    public function getById($id) {
        return $this->db->fetchRow("SELECT r.*, p.name as project_name FROM risks r JOIN projects p ON r.project_id = p.id WHERE r.id = ?", [$id]);
    }
    
    public function create($data) {
        return $this->db->insert('risks', $data);
    }
    
    public function update($id, $data) {
        return $this->db->update('risks', $data, 'id = ?', [$id]);
    }
    
    public function delete($id) {
        return $this->db->delete('risks', 'id = ?', [$id]);
    }
    
    public function getRiskSummary($projectId) {
        return $this->db->fetchRow(
            "SELECT COUNT(*) as total,
                SUM(CASE WHEN severity = 'critical' AND `check` != 'mitigated' THEN 1 ELSE 0 END) as critical,
                SUM(CASE WHEN severity = 'high' AND `check` != 'mitigated' THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN severity = 'medium' AND `check` != 'mitigated' THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN severity = 'low' AND `check` != 'mitigated' THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN `check` = 'mitigated' THEN 1 ELSE 0 END) as mitigated
             FROM risks WHERE project_id = ?",
            [$projectId]
        );
    }
    
    public function getPortfolioRisks($organizationId, $minSeverity = 'high') {
        $severityOrder = $minSeverity === 'critical' ? 1 : ($minSeverity === 'high' ? 2 : 3);
        
        return $this->db->fetchAll(
            "SELECT r.*, p.name as project_name, p.code as project_code, u.full_name as owner_name
             FROM risks r
             JOIN projects p ON r.project_id = p.id
             LEFT JOIN users u ON r.owner_id = u.id
             WHERE p.organization_id = ? AND p.is_archived = 0 AND r.`check` != 'mitigated'
             AND CASE r.severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END <= ?
             ORDER BY CASE r.severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 END, r.created_at DESC",
            [$organizationId, $severityOrder]
        );
    }
}
