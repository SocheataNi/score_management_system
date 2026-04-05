<?php
/**
 * Add Sample Data - Creates demo projects
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';

echo "<h1>Adding Sample Data...</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check if projects exist
    $count = $db->count('projects', 'id > 0');
    
    if ($count > 0) {
        echo "<p>Sample data already exists ($count projects found)</p>";
    } else {
        // Create sample projects
        $projects = [
            ['name' => 'Website Redesign', 'code' => 'WEB-001', 'description' => 'Complete redesign of company website', 'budget' => 50000],
            ['name' => 'Mobile App Development', 'code' => 'APP-001', 'description' => 'iOS and Android mobile app', 'budget' => 120000],
            ['name' => 'Database Migration', 'code' => 'DB-001', 'description' => 'Migrate from MySQL to PostgreSQL', 'budget' => 35000],
            ['name' => 'Security Audit', 'code' => 'SEC-001', 'description' => 'Comprehensive security assessment', 'budget' => 25000],
            ['name' => 'Cloud Infrastructure', 'code' => 'CLOUD-001', 'description' => 'AWS cloud migration project', 'budget' => 80000]
        ];
        
        foreach ($projects as $p) {
            $projectId = $db->insert('projects', [
                'organization_id' => 1,
                'name' => $p['name'],
                'code' => $p['code'],
                'description' => $p['description'],
                'owner_id' => 1,
                'start_date' => date('Y-m-01'),
                'end_date' => date('Y-m-d', strtotime('+3 months')),
                'budget' => $p['budget'],
                'status' => 'active',
                'priority' => ['critical', 'high', 'medium', 'low', 'medium'][array_rand(['critical', 'high', 'medium', 'low', 'medium'])]
            ]);
            
            // Add to team
            $db->insert('project_team', [
                'project_id' => $projectId,
                'user_id' => 1,
                'role' => 'Project Manager'
            ]);
            
            // Add sample scores
            $score = rand(60, 95);
            $db->insert('project_scores', [
                'project_id' => $projectId,
                'period_start' => date('Y-m-d', strtotime('-1 week')),
                'period_end' => date('Y-m-d'),
                'schedule_score' => rand(60, 100),
                'quality_score' => rand(60, 100),
                'risk_score' => rand(60, 100),
                'scope_score' => rand(60, 100),
                'stakeholder_score' => rand(60, 100),
                'overall_score' => $score,
                'rag_status' => $score >= 85 ? 'green' : ($score >= 70 ? 'amber' : 'red'),
                'calculated_by' => 1
            ]);
            
            // Add sample risks
            if (rand(0, 1)) {
                $db->insert('risks', [
                    'project_id' => $projectId,
                    'title' => 'Potential scope creep',
                    'description' => 'Additional features requested by stakeholders',
                    'category' => 'scope',
                    'severity' => ['low', 'medium', 'high'][array_rand(['low', 'medium', 'high'])],
                    'probability' => 'medium',
                    'impact' => 'medium',
                    'owner_id' => 1,
                    'status' => 'identified',
                    'check' => 'open',
                    'created_by' => 1
                ]);
            }
        }
        
        echo "<p style='color:green'>Created " . count($projects) . " sample projects!</p>";
    }
    
    echo "<p><a href='index.php' class='btn btn-primary'>Go to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>
