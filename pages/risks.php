<?php
$risk = new Risk();
$project = new Project();
$user = new User();

$orgId = $_SESSION['organization_id'] ?? 1;
$risks = $risk->getPortfolioRisks($orgId, 'low');
$projects = $project->getAll($orgId);
$users = $user->getAll($orgId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_risk'])) {
    $risk->create([
        'project_id' => $_POST['project_id'],
        'title' => $_POST['title'],
        'description' => $_POST['description'],
        'severity' => $_POST['severity'],
        'category' => $_POST['category'],
        'status' => 'identified',
        'created_by' => $_SESSION['user_id']
    ]);
    echo '<div class="alert alert-success">Risk created!</div>';
}
?>
<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#riskModal"><i class="fas fa-plus me-1"></i> New Risk</button>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Risk</th><th>Project</th><th>Severity</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($risks as $r): ?>
                <tr>
                    <td><strong><?php echo sanitize($r['title']); ?></strong></td>
                    <td><?php echo sanitize($r['project_name']); ?></td>
                    <td><span class="badge bg-<?php echo $r['severity'] === 'critical' ? 'danger' : ($r['severity'] === 'high' ? 'warning' : 'info'); ?>"><?php echo ucfirst($r['severity']); ?></span></td>
                    <td><span class="status-badge status-<?php echo $r['check']; ?>"><?php echo ucfirst($r['check']); ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($risks)): ?><tr><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-check-circle text-success me-1"></i> No risks - Great job!</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="riskModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">New Risk</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="save_risk" value="1">
                    <div class="mb-3"><label class="form-label">Project</label><select name="project_id" class="form-select" required><option value="">Select</option><?php foreach ($projects as $p): ?><option value="<?php echo $p['id']; ?>"><?php echo sanitize($p['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Severity</label><select name="severity" class="form-select"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
                    <div class="mb-3"><label class="form-label">Category</label><select name="category" class="form-select"><option value="technical">Technical</option><option value="scope">Scope</option><option value="schedule">Schedule</option><option value="budget">Budget</option></select></div>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create</button></div>
            </form>
        </div>
    </div>
</div>
