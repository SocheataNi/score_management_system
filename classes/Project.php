<?php
/**
 * Project Model
 */

class Project {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getAll($organizationId = null, $status = null, $search = null) {
        $sql = "SELECT p.*, u.full_name as owner_name,
                (SELECT rag_status FROM project_scores WHERE project_id = p.id ORDER BY COALESCE(period_end, score_date) DESC, id DESC LIMIT 1) as rag_status,
                (SELECT overall_score FROM project_scores WHERE project_id = p.id ORDER BY COALESCE(period_end, score_date) DESC, id DESC LIMIT 1) as latest_score
                FROM projects p 
                JOIN users u ON p.owner_id = u.id
                WHERE p.is_archived = 0";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND p.organization_id = ?";
            $params[] = $organizationId;
        }
        
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        if ($search) {
            $sql .= " AND (p.name LIKE ? OR p.code LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        
        $sql .= " ORDER BY p.updated_at DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getById($id) {
        return $this->db->fetchRow(
            "SELECT p.*, u.full_name as owner_name FROM projects p JOIN users u ON p.owner_id = u.id WHERE p.id = ?",
            [$id]
        );
    }
    
    public function getWithScores($id) {
        $project = $this->getById($id);
        if (!$project) return null;
        
        $project['latest_score'] = $this->db->fetchRow(
            "SELECT * FROM project_scores WHERE project_id = ? ORDER BY period_end DESC LIMIT 1",
            [$id]
        );
        
        $project['score_history'] = $this->db->fetchAll(
            "SELECT * FROM project_scores WHERE project_id = ? ORDER BY period_end DESC LIMIT 12",
            [$id]
        );
        
        $project['team'] = $this->db->fetchAll(
            "SELECT u.id, u.full_name, u.email, pt.role as project_role
             FROM project_team pt JOIN users u ON pt.user_id = u.id WHERE pt.project_id = ?",
            [$id]
        );
        
        $project['risks'] = $this->db->fetchAll(
            "SELECT r.*, u.full_name as owner_name FROM risks r LEFT JOIN users u ON r.owner_id = u.id WHERE r.project_id = ?",
            [$id]
        );
        
        $project['milestones'] = $this->db->fetchAll(
            "SELECT * FROM milestones WHERE project_id = ? ORDER BY due_date", [$id]
        );
        
        $project['dependencies'] = $this->db->fetchAll(
            "SELECT d.*, p.name as depends_on_name FROM dependencies d LEFT JOIN projects p ON d.depends_on_project_id = p.id WHERE d.project_id = ?",
            [$id]
        );
        
        return $project;
    }
    
    public function create($data) {
        $id = $this->db->insert('projects', $data);
        $this->db->insert('project_team', ['project_id' => $id, 'user_id' => $data['owner_id'], 'role' => 'Owner']);
        return $id;
    }
    
    public function update($id, $data) {
        return $this->db->update('projects', $data, 'id = ?', [$id]);
    }
    
    public function delete($id) {
        return $this->db->delete('projects', 'id = ?', [$id]);
    }
    
    public function getPortfolioStats($organizationId = null) {
        $sql = "SELECT 
                COUNT(*) as total_projects,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_projects,
                SUM(CASE WHEN status = 'planning' THEN 1 ELSE 0 END) as planning_projects,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_projects,
                AVG(s.overall_score) as avg_score,
                SUM(CASE WHEN s.rag_status = 'green' THEN 1 ELSE 0 END) as green_projects,
                SUM(CASE WHEN s.rag_status = 'amber' THEN 1 ELSE 0 END) as amber_projects,
                SUM(CASE WHEN s.rag_status = 'red' THEN 1 ELSE 0 END) as red_projects
            FROM projects p
            LEFT JOIN (SELECT project_id, overall_score, rag_status FROM project_scores WHERE id IN (SELECT MAX(id) FROM project_scores GROUP BY project_id)) s ON p.id = s.project_id
            WHERE p.is_archived = 0";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND p.organization_id = ?";
            $params[] = $organizationId;
        }
        
        return $this->db->fetchRow($sql, $params);
    }
    
    public function getByPriority($organizationId = null) {
        $sql = "SELECT p.*, s.overall_score as latest_score, s.rag_status,
                    (SELECT COUNT(*) FROM risks WHERE project_id = p.id AND `check` != 'mitigated') as open_risks
             FROM projects p
             LEFT JOIN (SELECT project_id, overall_score, rag_status FROM project_scores WHERE id IN (SELECT MAX(id) FROM project_scores GROUP BY project_id)) s ON p.id = s.project_id
             WHERE p.is_archived = 0 AND p.status IN ('planning', 'active')";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND p.organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY CASE p.priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 END, s.overall_score ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getDepartmentHeatmap($organizationId) {
        return $this->db->fetchAll(
            "SELECT u.department, COUNT(DISTINCT p.id) as project_count, AVG(s.overall_score) as avg_score,
                    SUM(CASE WHEN s.rag_status = 'green' THEN 1 ELSE 0 END) as green_count,
                    SUM(CASE WHEN s.rag_status = 'amber' THEN 1 ELSE 0 END) as amber_count,
                    SUM(CASE WHEN s.rag_status = 'red' THEN 1 ELSE 0 END) as red_count
             FROM projects p
             JOIN users u ON p.owner_id = u.id
             LEFT JOIN (SELECT project_id, overall_score, rag_status FROM project_scores WHERE id IN (SELECT MAX(id) FROM project_scores GROUP BY project_id)) s ON p.id = s.project_id
             WHERE p.organization_id = ? AND p.is_archived = 0 AND p.status = 'active'
             GROUP BY u.department",
            [$organizationId]
        );
    }
}
