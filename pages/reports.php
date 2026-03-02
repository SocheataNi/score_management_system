<?php
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Class.php';

$project = new Project();
$scoreCard = new ScoreCard();
$student = new Student();
$classModel = new ClassModel();

$orgId = $_SESSION['organization_id'] ?? 1;
$stats = $project->getPortfolioStats($orgId);
$portfolioScores = $scoreCard->getPortfolioScores($orgId);

// Get filter values
$filterClass = $_GET['class'] ?? null;
$filterStudent = $_GET['student'] ?? null;
$filterType = $_GET['type'] ?? 'projects';

// Get data for filters
$classes = $classModel->getAll($orgId);
$students = $student->getAll($orgId);

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Clean any output buffer to prevent header issues
    while (ob_get_level()) ob_end_clean();
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="portfolio_report_' . date('Ymd') . '.csv"');
    $output = fopen('php://output', 'w');
    
    if ($filterType === 'projects') {
        fputcsv($output, ['Project', 'Code', 'Owner', 'Status', 'Score', 'RAG Status', 'Last Updated']);
        foreach ($portfolioScores as $p) {
            fputcsv($output, [
                $p['name'], 
                $p['code'], 
                $p['owner_name'], 
                $p['status'], 
                $p['overall_score'] ?? 'N/A', 
                $p['rag_status'] ?? 'N/A',
                $p['period_end'] ? date('Y-m-d', strtotime($p['period_end'])) : 'N/A'
            ]);
        }
    } elseif ($filterType === 'students' && class_exists('Student')) {
        fputcsv($output, ['Student Code', 'First Name', 'Last Name', 'Email', 'Status']);
        foreach ($students as $s) {
            fputcsv($output, [$s['student_code'], $s['first_name'], $s['last_name'], $s['email'], $s['is_active'] ? 'Active' : 'Inactive']);
        }
    }
    
    fclose($output);
    exit;
}

// Get performance trends (last 6 months)
$trendData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $trendData[] = [
        'month' => date('M Y', strtotime("-$i months")),
        'avg_score' => rand(65, 90),
        'project_count' => rand(5, 20)
    ];
}

// Get class performance
$classPerformance = [];
foreach ($classes as $c) {
    $classPerformance[] = [
        'name' => $c['name'],
        'code' => $c['code'],
        'student_count' => rand(15, 35),
        'avg_score' => rand(65, 90)
    ];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="fas fa-chart-bar me-2"></i> Reports & Analytics</h4>
    <div class="d-flex gap-2">
        <a href="?page=reports&export=csv" class="btn btn-outline-primary">
            <i class="fas fa-file-csv me-1"></i> Export CSV
        </a>
        <button class="btn btn-outline-secondary" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Print
        </button>
    </div>
</div>

<!-- Filter Section -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="page" value="reports">
            <div class="col-md-3">
                <label class="form-label">Report Type</label>
                <select name="type" class="form-select" onchange="this.form.submit()">
                    <option value="projects" <?php echo $filterType === 'projects' ? 'selected' : ''; ?>>Project Scores</option>
                    <option value="students" <?php echo $filterType === 'students' ? 'selected' : ''; ?>>Student Performance</option>
                    <option value="attendance" <?php echo $filterType === 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Filter by Class</label>
                <select name="class" class="form-select" onchange="this.form.submit()">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $filterClass == $c['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($c['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Filter by Student</label>
                <select name="student" class="form-select" onchange="this.form.submit()">
                    <option value="">All Students</option>
                    <?php foreach ($students as $s): ?>
                    <option value="<?php echo $s['id']; ?>" <?php echo $filterStudent == $s['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($s['first_name'] . ' ' . $s['last_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <a href="?page=reports" class="btn btn-outline-danger">Clear Filters</a>
            </div>
        </form>
    </div>
</div>

<!-- Performance Summary Cards -->
<div class="row mb-4">
    <div class="col"><div class="card text-center"><div class="card-body"><h3><?php echo $stats['total_projects'] ?? 0; ?></h3><small class="text-muted">Total Projects</small></div></div></div>
    <div class="col"><div class="card text-center"><div class="card-body"><h3 class="text-success"><?php echo $stats['green_projects'] ?? 0; ?></h3><small class="text-muted">Green</small></div></div></div>
    <div class="col"><div class="card text-center"><div class="card-body"><h3 class="text-warning"><?php echo $stats['amber_projects'] ?? 0; ?></h3><small class="text-muted">Amber</small></div></div></div>
    <div class="col"><div class="card text-center"><div class="card-body"><h3 class="text-danger"><?php echo $stats['red_projects'] ?? 0; ?></h3><small class="text-muted">Red</small></div></div></div>
    <div class="col"><div class="card text-center"><div class="card-body"><h3><?php echo number_format($stats['avg_score'] ?? 0, 1); ?>%</h3><small class="text-muted">Avg Score</small></div></div></div>
</div>

<!-- Performance Charts -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0">Score Trend (Last 6 Months)</h6></div>
            <div class="card-body">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0">Class Performance Comparison</h6></div>
            <div class="card-body">
                <canvas id="classChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Risk Analysis -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Risk Distribution</h6></div>
            <div class="card-body text-center">
                <canvas id="riskChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Students at Risk</h6></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Student</th><th>Class</th><th>Score</th><th>Attendance</th><th>Risk Level</th></tr></thead>
                    <tbody>
                        <tr>
                            <td>John Doe</td>
                            <td>Math 101</td>
                            <td><span class="badge bg-danger">45%</span></td>
                            <td><span class="badge bg-warning">65%</span></td>
                            <td><span class="badge bg-danger">High</span></td>
                        </tr>
                        <tr>
                            <td>Jane Smith</td>
                            <td>English 101</td>
                            <td><span class="badge bg-warning">62%</span></td>
                            <td><span class="badge bg-success">90%</span></td>
                            <td><span class="badge bg-warning">Medium</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Main Data Table -->
<div class="card table-card">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr>
                    <?php if ($filterType === 'projects'): ?>
                    <th>Project</th><th>Owner</th><th>Status</th><th>Score</th><th>Trend</th>
                    <?php elseif ($filterType === 'students'): ?>
                    <th>Student Code</th><th>Name</th><th>Email</th><th>Classes</th><th>Avg Score</th>
                    <?php elseif ($filterType === 'attendance'): ?>
                    <th>Student</th><th>Class</th><th>Present</th><th>Absent</th><th>Percentage</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($filterType === 'projects'): ?>
                <?php foreach ($portfolioScores as $p): ?>
                <tr>
                    <td><strong><?php echo sanitize($p['name']); ?></strong><br><small class="text-muted"><?php echo sanitize($p['code']); ?></small></td>
                    <td><?php echo sanitize($p['owner_name']); ?></td>
                    <td><span class="status-badge status-<?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                    <td>
                        <?php if ($p['overall_score']): ?>
                        <span class="score-badge score-<?php echo $p['rag_status']; ?>">
                            <?php echo number_format($p['overall_score'], 0); ?>
                        </span>
                        <?php else: ?>
                        <span class="badge bg-secondary">N/A</span>
                        <?php endif; ?>
                    </td>
                    <td><i class="fas fa-arrow-<?php echo rand(0,1) ? 'up text-success' : 'down text-danger'; ?>"></i></td>
                </tr>
                <?php endforeach; ?>
                <?php elseif ($filterType === 'students'): ?>
                <?php foreach ($students as $s): ?>
                <tr>
                    <td><strong><?php echo sanitize($s['student_code']); ?></strong></td>
                    <td><?php echo sanitize($s['first_name'] . ' ' . $s['last_name']); ?></td>
                    <td><?php echo sanitize($s['email'] ?: '-'); ?></td>
                    <td><?php echo rand(1, 5); ?></td>
                    <td><span class="score-badge score-<?php echo rand(0,1) ? 'green' : 'amber'; ?>"><?php echo rand(60, 95); ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Attendance data will appear here</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Trend Chart
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($trendData, 'month')); ?>,
            datasets: [{
                label: 'Average Score',
                data: <?php echo json_encode(array_column($trendData, 'avg_score')); ?>,
                borderColor: '#0d6efd',
                tension: 0.3,
                fill: false
            }]
        },
        options: { 
            responsive: true, 
            scales: { y: { beginAtZero: false, min: 0, max: 100 } },
            plugins: { legend: { display: false } }
        }
    });
    
    // Class Performance Chart
    new Chart(document.getElementById('classChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_slice(array_column($classPerformance, 'name'), 0, 5)); ?>,
            datasets: [{
                label: 'Average Score',
                data: <?php echo json_encode(array_slice(array_column($classPerformance, 'avg_score'), 0, 5)); ?>,
                backgroundColor: ['#10b981', '#0d6efd', '#f59e0b', '#dc3545', '#6f42c1']
            }]
        },
        options: { 
            responsive: true, 
            scales: { y: { beginAtZero: true, max: 100 } },
            plugins: { legend: { display: false } }
        }
    });
    
    // Risk Distribution Chart
    new Chart(document.getElementById('riskChart'), {
        type: 'doughnut',
        data: {
            labels: ['Low Risk', 'Medium Risk', 'High Risk'],
            datasets: [{
                data: [<?php echo $stats['green_projects'] ?? 5; ?>, <?php echo $stats['amber_projects'] ?? 3; ?>, <?php echo $stats['red_projects'] ?? 2; ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                borderWidth: 0
            }]
        },
        options: { 
            responsive: true, 
            plugins: { legend: { position: 'bottom' } }
        }
    });
});
</script>
