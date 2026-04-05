<?php
/**
 * ScoreCard Model
 */

class ScoreCard {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getTemplates($organizationId = null) {
        $sql = "SELECT st.*, u.username as created_by_name
                FROM scorecard_templates st
                JOIN users u ON st.created_by = u.id";
        $params = [];
        
        if ($organizationId) {
            $sql .= " WHERE st.organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY st.is_default DESC, st.name";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getTemplateById($id) {
        $template = $this->db->fetchRow("SELECT * FROM scorecard_templates WHERE id = ?", [$id]);
        if ($template) {
            $template['metrics'] = $this->getMetrics($id);
        }
        return $template;
    }
    
    public function getMetrics($templateId) {
        return $this->db->fetchAll(
            "SELECT * FROM scorecard_metrics WHERE template_id = ? AND is_active = 1 ORDER BY display_order",
            [$templateId]
        );
    }
    
    public function createTemplate($data) {
        $id = $this->db->insert('scorecard_templates', $data);
        if ($data['is_default'] ?? false) {
            $this->db->query("UPDATE scorecard_templates SET is_default = 0 WHERE organization_id = ? AND id != ?", [$data['organization_id'], $id]);
        }
        return $id;
    }
    
    public function addMetric($templateId, $data) {
        $data['template_id'] = $templateId;
        return $this->db->insert('scorecard_metrics', $data);
    }
    
    public function assignToProject($projectId, $templateId, $userId) {
        $this->db->query("UPDATE project_scorecards SET effective_to = CURDATE() WHERE project_id = ? AND effective_to IS NULL", [$projectId]);
        return $this->db->insert('project_scorecards', [
            'project_id' => $projectId,
            'template_id' => $templateId,
            'effective_from' => date('Y-m-d'),
            'created_by' => $userId
        ]);
    }
    
    public function getProjectScorecard($projectId) {
        $scorecard = $this->db->fetchRow(
            "SELECT ps.*, st.name as template_name FROM project_scorecards ps
             JOIN scorecard_templates st ON ps.template_id = st.id
             WHERE ps.project_id = ? AND ps.effective_to IS NULL ORDER BY ps.effective_from DESC LIMIT 1",
            [$projectId]
        );
        if ($scorecard) {
            $scorecard['metrics'] = $this->getMetrics($scorecard['template_id']);
        }
        return $scorecard;
    }
    
    public function getDefaultTemplate($organizationId) {
        $template = $this->db->fetchRow("SELECT * FROM scorecard_templates WHERE organization_id = ? AND is_default = 1", [$organizationId]);
        if ($template) {
            $template['metrics'] = $this->getMetrics($template['id']);
        }
        return $template;
    }
    
    public function addCheckin($data) {
        $existing = $this->db->fetchRow(
            "SELECT id FROM metric_checkins WHERE project_id = ? AND metric_id = ? AND period_start = ?",
            [$data['project_id'], $data['metric_id'], $data['period_start']]
        );
        
        if ($existing) {
            return $this->db->update('metric_checkins', $data, 'id = ?', [$existing['id']]);
        }
        return $this->db->insert('metric_checkins', $data);
    }
    
    public function calculateScore($projectId, $periodStart = null, $periodEnd = null) {
        if (!$periodStart) $periodStart = date('Y-m-d', strtotime('monday this week'));
        if (!$periodEnd) $periodEnd = date('Y-m-d', strtotime('sunday this week'));
        
        $scorecard = $this->getProjectScorecard($projectId);
        
        if (!$scorecard) {
            $project = new Project();
            $projectData = $project->getById($projectId);
            $scorecard = $this->getDefaultTemplate($projectData['organization_id']);
            if ($scorecard) $scorecard['metrics'] = $this->getMetrics($scorecard['id']);
        }
        
        if (!$scorecard || empty($scorecard['metrics'])) return null;
        
        $scores = [];
        $totalWeight = 0;
        $weightedSum = 0;
        
        foreach ($scorecard['metrics'] as $metric) {
            $checkin = $this->db->fetchRow(
                "SELECT * FROM metric_checkins WHERE project_id = ? AND metric_id = ? AND period_start <= ? AND period_end >= ? ORDER BY created_at DESC LIMIT 1",
                [$projectId, $metric['id'], $periodEnd, $periodStart]
            );
            
            $score = 0;
            if ($checkin && $checkin['max_value'] > 0) {
                $score = ($checkin['value'] / $checkin['max_value']) * 100;
            }
            
            $scores[$metric['category']] = ['score' => $score, 'weight' => $metric['weight']];
            $totalWeight += $metric['weight'];
            $weightedSum += $score * $metric['weight'];
        }
        
        $overallScore = $totalWeight > 0 ? $weightedSum / $totalWeight : 0;
        $ragStatus = $overallScore >= SCORE_GREEN ? 'green' : ($overallScore >= SCORE_AMBER ? 'amber' : 'red');
        
        $scoreData = [
            'project_id' => $projectId,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'schedule_score' => $scores['schedule']['score'] ?? null,
            'quality_score' => $scores['quality']['score'] ?? null,
            'risk_score' => $scores['risk']['score'] ?? null,
            'scope_score' => $scores['scope']['score'] ?? null,
            'stakeholder_score' => $scores['stakeholder']['score'] ?? null,
            'overall_score' => $overallScore,
            'rag_status' => $ragStatus,
            'score_details' => json_encode($scores),
            'calculated_by' => $_SESSION['user_id'] ?? 1
        ];
        
        $existingScore = $this->db->fetchRow("SELECT id FROM project_scores WHERE project_id = ? AND period_start = ?", [$projectId, $periodStart]);
        
        if ($existingScore) {
            $this->db->update('project_scores', $scoreData, 'id = ?', [$existingScore['id']]);
            return $existingScore['id'];
        }
        
        return $this->db->insert('project_scores', $scoreData);
    }
    
    public function getScoreHistory($projectId, $limit = 12) {
        return $this->db->fetchAll("SELECT * FROM project_scores WHERE project_id = ? ORDER BY period_end DESC LIMIT ?", [$projectId, $limit]);
    }
    
    public function getScoreExplanation($projectId) {
        $latestScore = $this->db->fetchRow("SELECT * FROM project_scores WHERE project_id = ? ORDER BY period_end DESC LIMIT 1", [$projectId]);
        if (!$latestScore || !$latestScore['score_details']) return [];
        
        $details = array_values(json_decode($latestScore['score_details'], true) ?: []);
        usort($details, function($a, $b) { return $b['score'] - $a['score']; });
        
        return ['highest' => array_slice($details, 0, 2), 'lowest' => array_slice($details, -2)];
    }
    
    public function getPortfolioScores($organizationId = null) {
        $sql = "SELECT p.id, p.name, p.code, p.status, p.priority, s.overall_score, s.rag_status, s.period_end, u.full_name as owner_name
                FROM projects p
                LEFT JOIN (SELECT project_id, overall_score, rag_status, period_end FROM project_scores WHERE id IN (SELECT MAX(id) FROM project_scores GROUP BY project_id)) s ON p.id = s.project_id
                JOIN users u ON p.owner_id = u.id
                WHERE p.is_archived = 0";
        $params = [];
        
        if ($organizationId) {
            $sql .= " AND p.organization_id = ?";
            $params[] = $organizationId;
        }
        
        $sql .= " ORDER BY s.overall_score ASC, p.priority DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
}
