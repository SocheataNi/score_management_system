<?php
/**
 * Notification Model
 * Handles user notifications and alerts
 */

class Notification {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Check if notifications table exists
     */
    private function tableExists() {
        try {
            $result = $this->db->fetchRow("SHOW TABLES LIKE 'notifications'");
            return !empty($result);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Create a new notification
     */
    public function create($data) {
        try {
            if (!$this->tableExists()) return false;
            $type = $data['type'] ?? 'info';
            if ($type === 'danger') {
                $type = 'error';
            }
            if (!in_array($type, ['info', 'warning', 'error', 'success'], true)) {
                $type = 'info';
            }
            
            return $this->db->insert('notifications', [
                'user_id' => $data['user_id'],
                'title' => $data['title'],
                'message' => $data['message'],
                'type' => $type,
                'link' => $data['link'] ?? null
            ]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get notifications for a user
     */
    public function getByUser($userId, $limit = 20) {
        try {
            if (!$this->tableExists()) return [];
            return $this->db->fetchAll(
                "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
                [$userId, $limit]
            );
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get unread notification count
     */
    public function getUnreadCount($userId) {
        try {
            if (!$this->tableExists()) return 0;
            $result = $this->db->fetchRow(
                "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
                [$userId]
            );
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($id, $userId) {
        try {
            if (!$this->tableExists()) return false;
            return $this->db->update(
                'notifications',
                ['is_read' => 1, 'read_by' => $userId, 'read_at' => date('Y-m-d H:i:s')],
                'id = ? AND user_id = ?',
                [$id, $userId]
            );
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Mark all notifications as read
     */
    public function markAllAsRead($userId) {
        try {
            if (!$this->tableExists()) return false;
            return $this->db->update(
                'notifications',
                ['is_read' => 1, 'read_by' => $userId, 'read_at' => date('Y-m-d H:i:s')],
                'user_id = ? AND is_read = 0',
                [$userId]
            );
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Delete a notification
     */
    public function delete($id, $userId) {
        try {
            if (!$this->tableExists()) return false;
            return $this->db->delete('notifications', 'id = ? AND user_id = ?', [$id, $userId]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Send risk alert to relevant users
     */
    public function sendRiskAlert($studentId, $riskType, $details) {
        try {
            if (!$this->tableExists()) return false;
            
            $student = new Student();
            $studentData = $student->getById($studentId);
            
            if (!$studentData) return false;
            
            // Get student's classes to find teachers
            $classes = $student->getClasses($studentId);
            
            $notifications = [];
            
            // Notify teachers
            foreach ($classes as $class) {
                if ($class['teacher_id']) {
                    $notifications[] = [
                        'user_id' => $class['teacher_id'],
                        'title' => "Risk Alert: {$studentData['first_name']} {$studentData['last_name']}",
                        'message' => "Student {$studentData['first_name']} {$studentData['last_name']} is at risk due to {$riskType}. " . 
                                     (isset($details['score']) ? "Score: {$details['score']}%" : '') . " " .
                                     (isset($details['attendance']) ? "Attendance: {$details['attendance']}%" : ''),
                        'type' => 'danger',
                        'link' => "?page=students&action=view&id={$studentId}"
                    ];
                }
            }
            
            // Also notify admins
            $admins = $this->db->fetchAll("SELECT id FROM users WHERE role = 'admin'");
            foreach ($admins as $admin) {
                $notifications[] = [
                    'user_id' => $admin['id'],
                    'title' => "Risk Alert: {$studentData['first_name']} {$studentData['last_name']}",
                    'message' => "Student {$studentData['first_name']} {$studentData['last_name']} is at risk due to {$riskType}.",
                    'type' => 'danger',
                    'link' => "?page=students&action=view&id={$studentId}"
                ];
            }
            
            // Create all notifications
            foreach ($notifications as $notif) {
                $this->create($notif);
            }
            
            return count($notifications);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Check and create risk alerts based on thresholds
     */
    public function checkRiskAlerts($organizationId) {
        try {
            if (!$this->tableExists()) return;
            
            // Get risk rules
            $rules = $this->db->fetchAll(
                "SELECT * FROM risk_rules WHERE organization_id = ? AND is_active = 1",
                [$organizationId]
            );
            
            if (empty($rules)) return;
            
            foreach ($rules as $rule) {
                if ($rule['rule_type'] === 'low_score') {
                    // Check for students with low scores
                    // This would require joining with student_scores table
                    // Placeholder for now
                } elseif ($rule['rule_type'] === 'low_attendance') {
                    // Check for students with low attendance
                    $threshold = $rule['threshold_value'];
                    // Would query attendance data and send alerts
                }
            }
        } catch (Exception $e) {
            // Silently fail
        }
    }
}
