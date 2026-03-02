<?php
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Class.php';

$project = new Project();
$scoreCard = new ScoreCard();
$risk = new Risk();
$student = new Student();
$classModel = new ClassModel();

$orgId = $_SESSION['organization_id'] ?? 1;
$stats = $project->getPortfolioStats($orgId);
$priorityProjects = $project->getByPriority($orgId);
$portfolioRisks = $risk->getPortfolioRisks($orgId, 'high');
$departmentData = $project->getDepartmentHeatmap($orgId);

// Get additional stats
$students = $student->getAll($orgId);
$classes = $classModel->getAll($orgId);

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

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #4f46e5;">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                            <i class="fas fa-folder-open text-primary fs-4"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-muted mb-0 small">Total Projects</p>
                        <h3 class="mb-0"><?php echo $stats['total_projects'] ?? 0; ?></h3>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-success"><i class="fas fa-arrow-up me-1"></i><?php echo $stats['active_projects'] ?? 0; ?> active</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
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
    <div class="col-md-3">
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
    <div class="col-md-3">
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
</div>

<!-- Charts Row -->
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

<!-- Priority Projects & Risks -->
<div class="row mb-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-star text-warning me-2"></i>Priority Projects</h6>
                <a href="?page=projects" class="btn btn-sm btn-outline-primary">View All</a>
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
                                <a href="?page=projects&action=view&id=<?php echo $p['id']; ?>" class="text-decoration-none">
                                    <strong><?php echo sanitize($p['name']); ?></strong>
                                    <br><small class="text-muted"><?php echo sanitize($p['code']); ?></small>
                                </a>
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
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-shield-alt text-danger me-2"></i>Risk Alerts</h6>
                <a href="?page=risks" class="btn btn-sm btn-outline-danger">View All</a>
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

<!-- Quick Actions -->
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0"><i class="fas fa-bolt text-warning me-2"></i>Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="?page=projects&action=create" class="btn btn-outline-primary w-100 py-3">
                            <i class="fas fa-plus-circle me-2"></i>New Project
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="?page=students&action=create" class="btn btn-outline-success w-100 py-3">
                            <i class="fas fa-user-plus me-2"></i>Add Student
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="?page=classes&action=create" class="btn btn-outline-info w-100 py-3">
                            <i class="fas fa-school me-2"></i>Create Class
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="?page=reports" class="btn btn-outline-warning w-100 py-3">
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

    // Class Performance Bar Chart
    new Chart(document.getElementById('classChart'), {
        type: 'bar',
        data: {
            labels: ['Math', 'English', 'Science', 'History'],
            datasets: [{
                label: 'Avg Score',
                data: [85, 78, 82, 76],
                backgroundColor: [
                    'rgba(79, 70, 229, 0.8)',
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(245, 158, 11, 0.8)',
                    'rgba(239, 68, 68, 0.8)'
                ],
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
</script>
