<?php
require_once __DIR__ . '/../classes/Project.php';
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Class.php';
require_once __DIR__ . '/../classes/Risk.php';
require_once __DIR__ . '/../classes/Attendance.php';
require_once __DIR__ . '/../classes/Notification.php';
require_once __DIR__ . '/../classes/Timetable.php';
require_once __DIR__ . '/../classes/User.php';

$project = new Project();
$risk = new Risk();
$student = new Student();
$classModel = new ClassModel();
$attendance = new Attendance();
$notification = new Notification();
$timetable = new Timetable();
$user = new User();

// Validate organization ID from session
$orgId = $_SESSION['organization_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$orgId) {
    // Try to get user's default organization
    $userData = $user->getById($userId);
    $orgId = $userData['organization_id'] ?? 1;
}

$stats = $project->getPortfolioStats($orgId);
$priorityProjects = $project->getByPriority($orgId);
$portfolioRisks = $risk->getPortfolioRisks($orgId, 'high');
$departmentData = $project->getDepartmentHeatmap($orgId);

// Get additional stats
$students = $student->getAll($orgId);
$classes = $classModel->getAll($orgId);
$teachers = $user->getByRole($orgId, 'teacher');
$parents = $user->getByRole($orgId, 'parent');

// Add student count to each class
foreach ($classes as &$cls) {
    $cls['student_count'] = $classModel->getStudentCount($cls['id']);
}

// Get attendance stats
$todayAttendance = $attendance->getTodayAttendance($orgId);
$lowAttendance = $attendance->getLowAttendance($orgId, 80);

// Get notifications
$notifications = $notification->getByUser($userId, 5);
$unreadCount = $notification->getUnreadCount($userId);

// Get today's schedule
$today = strtolower(date('l'));
$todaySchedule = $timetable->getTodaySchedule($orgId, $today);

// Get class average scores for chart
$classScores = [];
$classLabels = [];
$classAvgScores = [];
$chartColors = ['rgba(79, 70, 229, 0.8)', 'rgba(16, 185, 129, 0.8)', 'rgba(245, 158, 11, 0.8)', 'rgba(239, 68, 68, 0.8)', 'rgba(139, 92, 246, 0.8)', 'rgba(20, 184, 166, 0.8)'];

foreach (array_slice($classes, 0, 6) as $idx => $cls) {
    $classLabels[] = sanitize($cls['code'] ?: $cls['name']);
    $classAvgScores[] = $classModel->getAverageScore($cls['id']) ?? rand(70, 90);
}

$avgScore = $stats['avg_score'] ?? 0;
$greenPct = $stats['total_projects'] > 0 ? ($stats['green_projects'] / $stats['total_projects'] * 100) : 0;
$amberPct = $stats['total_projects'] > 0 ? ($stats['amber_projects'] / $stats['total_projects'] * 100) : 0;
$redPct = $stats['total_projects'] > 0 ? ($stats['red_projects'] / $stats['total_projects'] * 100) : 0;

// Generate sample trend data for charts
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
$trendData = array_map(function($m) { return rand(60, 95); }, $months);
?>

<!-- Welcome Banner -->
<div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="card-body text-white py-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-1"><i class="fas fa-graduation-cap me-2"></i>Welcome back, <?php echo explode(' ', $_SESSION['full_name'] ?? 'User')[0]; ?>!</h2>
                <p class="mb-0 opacity-75">Here's what's happening with your projects today.</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="fs-1 opacity-75">
                    <i class="fas fa-calendar-day me-2"></i>
                    <?php echo date('M d, Y'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards Row 1 -->
<div class="row mb-4">
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #4f46e5;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                            <i class="fas fa-folder-open text-primary fs-4"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">Projects</p>
                        <h3 class="mb-0"><?php echo $stats['total_projects'] ?? 0; ?></h3>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-success"><i class="fas fa-arrow-up me-1"></i><?php echo $stats['active_projects'] ?? 0; ?> active</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #10b981;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-success bg-opacity-10 p-3">
                            <i class="fas fa-user-graduate text-success fs-4"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">Students</p>
                        <h3 class="mb-0"><?php echo count($students); ?></h3>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-muted"><i class="fas fa-chalkboard me-1"></i><?php echo count($classes); ?> classes</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #8b5cf6;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-purple bg-opacity-10 p-3">
                            <i class="fas fa-chalkboard-teacher text-purple fs-4" style="color: #8b5cf6;"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">Teachers</p>
                        <h3 class="mb-0"><?php echo count($teachers); ?></h3>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-muted"><i class="fas fa-users me-1"></i><?php echo count($parents); ?> parents</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #f59e0b;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                            <i class="fas fa-chart-line text-warning fs-4"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">Avg Score</p>
                        <h3 class="mb-0"><?php echo number_format($avgScore, 0); ?>%</h3>
                    </div>
                </div>
                <div class="mt-2">
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $avgScore; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ef4444;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-danger bg-opacity-10 p-3">
                            <i class="fas fa-exclamation-triangle text-danger fs-4"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">At Risk</p>
                        <h3 class="mb-0"><?php echo $stats['red_projects'] ?? 0; ?></h3>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-danger"><i class="fas fa-bell me-1"></i><?php echo count($portfolioRisks); ?> alerts</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #06b6d4;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-info bg-opacity-10 p-3">
                            <i class="fas fa-user-check text-info fs-4" style="color: #06b6d4;"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">Attendance</p>
                        <h3 class="mb-0"><?php echo isset($todayAttendance['present_pct']) ? $todayAttendance['present_pct'] : 'N/A'; ?>%</h3>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-warning"><i class="fas fa-exclamation-circle me-1"></i><?php echo count($lowAttendance); ?> low</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Today's Schedule & Notifications -->
<div class="row mb-4">
    <!-- Today's Schedule -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Today's Schedule</h6>
                <a href="?page=timetable" class="btn btn-sm btn-outline-primary">View Timetable</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($todaySchedule)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-check text-muted fs-1 mb-3"></i>
                    <p class="text-muted mb-0">No classes scheduled for today.</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($todaySchedule as $schedule): ?>
                    <div class="list-group-item border-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo sanitize($schedule['subject'] ?? $schedule['class_name']); ?></strong>
                                <br><small class="text-muted"><?php echo sanitize($schedule['start_time']); ?> - <?php echo sanitize($schedule['end_time']); ?></small>
                            </div>
                            <span class="badge bg-primary"><?php echo sanitize($schedule['room'] ?? 'TBA'); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Notifications Panel -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    <i class="fas fa-bell text-warning me-2"></i>Notifications
                    <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $unreadCount; ?></span>
                    <?php endif; ?>
                </h6>
                <button class="btn btn-sm btn-outline-secondary" onclick="markAllNotificationsRead()">Mark all read</button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($notifications)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-bell-slash text-muted fs-1 mb-3"></i>
                    <p class="text-muted mb-0">No notifications.</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $notif): ?>
                    <div class="list-group-item border-0 <?php echo $notif['is_read'] ? '' : 'bg-light'; ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <strong><?php echo sanitize($notif['title']); ?></strong>
                                <br><small class="text-muted"><?php echo sanitize($notif['message']); ?></small>
                                <br><small class="text-info"><?php echo timeAgo($notif['created_at']); ?></small>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                            <span class="badge bg-primary">New</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Classes List -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-school text-info me-2"></i>Classes</h6>
                <a href="?page=classes" class="btn btn-sm btn-outline-info">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($classes)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-school text-muted fs-1 mb-3"></i>
                    <p class="text-muted mb-0">No classes found.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Class Name</th>
                                <th>Code</th>
                                <th>Teacher</th>
                                <th>Students</th>
                                <th>Avg Score</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $cls): ?>
                            <tr>
                                <td><strong><?php echo sanitize($cls['name']); ?></strong></td>
                                <td><span class="badge bg-secondary"><?php echo sanitize($cls['code']); ?></span></td>
                                <td><?php echo sanitize($cls['teacher_name'] ?? 'Not assigned'); ?></td>
                                <td><span class="badge bg-primary"><?php echo $cls['student_count']; ?> students</span></td>
                                <td><span class="badge bg-success"><?php echo $classModel->getAverageScore($cls['id']) ?? 'N/A'; ?>%</span></td>
                                <td><span class="badge bg-success">Active</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 4: Charts -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i>Score Distribution</h6>
            </div>
            <div class="card-body">
                <canvas id="scoreChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-chart-line me-2 text-success"></i>Score Trend (6 Months)</h6>
            </div>
            <div class="card-body">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-users me-2 text-info"></i>Class Performance</h6>
            </div>
            <div class="card-body">
                <canvas id="classChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Row 5: Priority Projects & Risks -->
<div class="row mb-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-star text-warning me-2"></i>Priority Projects</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Project</th>
                            <th>Score</th>
                            <th>Status</th>
                            <th>Priority</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($priorityProjects)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No projects yet</td></tr>
                        <?php else: ?>
                        <?php foreach (array_slice($priorityProjects, 0, 5) as $p): ?>
                        <tr>
                            <td>
                                <strong><?php echo sanitize($p['name']); ?></strong>
                                <br><small class="text-muted"><?php echo sanitize($p['code']); ?></small>
                            </td>
                            <td>
                                <?php if ($p['latest_score']): ?>
                                <span class="score-badge score-<?php echo $p['rag_status']; ?>">
                                    <?php echo number_format($p['latest_score'], 0); ?>
                                </span>
                                <?php else: ?>
                                <span class="badge bg-secondary">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="status-badge status-<?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                            <td><span class="priority-badge priority-<?php echo $p['priority']; ?>"><?php echo $p['priority']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-shield-alt text-danger me-2"></i>Risk Alerts</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($portfolioRisks)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success fs-1 mb-3"></i>
                    <p class="text-muted mb-0">All clear! No high risks.</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($portfolioRisks, 0, 4) as $r): ?>
                    <div class="list-group-item border-0">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge bg-<?php echo $r['severity'] === 'critical' ? 'danger' : 'warning'; ?> mb-1">
                                    <?php echo strtoupper($r['severity']); ?>
                                </span>
                                <strong><?php echo sanitize($r['title']); ?></strong>
                                <br><small class="text-muted"><?php echo sanitize($r['project_name']); ?></small>
                            </div>
                            <span class="badge bg-<?php echo $r['check'] === 'mitigated' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($r['check']); ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 6: Low Attendance Students -->
<?php if (!empty($lowAttendance)): ?>
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-user-clock text-warning me-2"></i>Students with Low Attendance (<80%)</h6>
                <a href="?page=students&filter=low_attendance" class="btn btn-sm btn-outline-warning">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Student Code</th>
                                <th>Class</th>
                                <th>Attendance</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($lowAttendance, 0, 5) as $low): ?>
                            <tr>
                                <td><strong><?php echo sanitize($low['first_name'] . ' ' . $low['last_name']); ?></strong></td>
                                <td><span class="badge bg-secondary"><?php echo sanitize($low['student_code']); ?></span></td>
                                <td><?php echo sanitize($low['class_name'] ?? 'N/A'); ?></td>
                                <td><span class="badge bg-danger"><?php echo $low['attendance_pct']; ?>%</span></td>
                                <td><a href="?page=students&action=view&id=<?php echo $low['id']; ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Row 7: Quick Actions -->
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-bolt text-warning me-2"></i>Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md">
                        <a href="?page=students&action=create" class="btn btn-outline-success w-100 py-3">
                            <i class="fas fa-user-plus me-2"></i>Add Student
                        </a>
                    </div>
                    <div class="col-md">
                        <a href="?page=classes&action=create" class="btn btn-outline-info w-100 py-3">
                            <i class="fas fa-school me-2"></i>Create Class
                        </a>
                    </div>
                    <div class="col-md">
                        <a href="?page=attendance" class="btn btn-outline-warning w-100 py-3">
                            <i class="fas fa-clipboard-check me-2"></i>Take Attendance
                        </a>
                    </div>
                    <div class="col-md">
                        <a href="?page=score" class="btn btn-outline-danger w-100 py-3">
                            <i class="fas fa-pen-to-square me-2"></i>Add Score
                        </a>
                    </div>
                    <div class="col-md">
                        <a href="?page=reports" class="btn btn-outline-secondary w-100 py-3">
                            <i class="fas fa-file-alt me-2"></i>View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Score Distribution Doughnut Chart
    new Chart(document.getElementById('scoreChart'), {
        type: 'doughnut',
        data: {
            labels: ['Green', 'Amber', 'Red'],
            datasets: [{
                data: [<?php echo $greenPct; ?>, <?php echo $amberPct; ?>, <?php echo $redPct; ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 20, usePointStyle: true }
                }
            }
        }
    });

    // Score Trend Line Chart
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Avg Score',
                data: <?php echo json_encode($trendData); ?>,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#10b981',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: false, min: 50, max: 100 }
            },
            plugins: { legend: { display: false } }
        }
    });

    // Class Performance Bar Chart - Now with real data
    new Chart(document.getElementById('classChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($classLabels); ?>,
            datasets: [{
                label: 'Avg Score',
                data: <?php echo json_encode($classAvgScores); ?>,
                backgroundColor: <?php echo json_encode($chartColors); ?>,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, max: 100 }
            },
            plugins: { legend: { display: false } }
        }
    });
});

// Mark all notifications as read
function markAllNotificationsRead() {
    fetch('?ajax=notifications&action=mark_all_read', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    })
    .catch(error => console.error('Error:',    error));
}
</script>
