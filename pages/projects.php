<?php
$project = new Project();
$scoreCard = new ScoreCard();
$user = new User();

$orgId = $_SESSION['organization_id'] ?? 1;
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif ($action === 'save') {
        $data = [
            'organization_id' => $orgId,
            'name' => $_POST['name'],
            'code' => strtoupper($_POST['code']),
            'description' => $_POST['description'],
            'owner_id' => $_POST['owner_id'],
            'timeline_start' => $_POST['timeline_start'],
            'timeline_end' => $_POST['timeline_end'],
            'budget' => $_POST['budget'] ?: null,
            'goals' => $_POST['goals'],
            'status' => $_POST['status'] ?? 'planning',
            'priority' => $_POST['priority'] ?? 'medium'
        ];
        $id = $project->create($data);
        $scoreCard->assignToProject($id, 1, $_SESSION['user_id']);
        echo '<div class="alert alert-success">Project created!</div>';
    }
}

$users = $user->getAll($orgId);
$status = $_GET['status'] ?? null;
$projects = $project->getAll($orgId, $status);

if ($action === 'view' && isset($_GET['id'])) {
    $projectData = $project->getWithScores($_GET['id']);
    if (!$projectData) { echo '<div class="alert alert-danger">Project not found</div>'; $action = 'list'; }
}
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <a href="?page=projects" class="btn btn-sm <?php echo !$status ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
        <a href="?page=projects&status=active" class="btn btn-sm <?php echo $status === 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">Active</a>
        <a href="?page=projects&status=planning" class="btn btn-sm <?php echo $status === 'planning' ? 'btn-primary' : 'btn-outline-primary'; ?>">Planning</a>
    </div>
    <?php if (isPMOwner()): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal"><i class="fas fa-plus me-1"></i> New Project</button>
    <?php endif; ?>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Project</th><th>Owner</th><th>Status</th><th>Priority</th><th>Score</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($projects as $p): ?>
                <tr>
                    <td><a href="?page=projects&action=view&id=<?php echo $p['id']; ?>"><strong><?php echo sanitize($p['name']); ?></strong><br><small class="text-muted"><?php echo sanitize($p['code']); ?></small></a></td>
                    <td><?php echo sanitize($p['owner_name']); ?></td>
                    <td><span class="status-badge status-<?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                    <td><span class="priority-badge priority-<?php echo $p['priority']; ?>"><?php echo $p['priority']; ?></span></td>
                    <td><?php if ($p['latest_score']): ?><span class="score-badge score-<?php echo $p['rag_status']; ?>"><?php echo number_format($p['latest_score'], 0); ?></span><?php else: ?><span class="badge bg-secondary">N/A</span><?php endif; ?></td>
                    <td><a href="?page=projects&action=view&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="createModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">New Project</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Code *</label><input type="text" name="code" class="form-control" placeholder="PROJ-001" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                    <div class="row mb-3">
                        <div class="col"><label class="form-label">Owner *</label><select name="owner_id" class="form-select" required><option value="">Select</option><?php foreach ($users as $u): ?><option value="<?php echo $u['id']; ?>"><?php echo sanitize($u['full_name']); ?></option><?php endforeach; ?></select></div>
                        <div class="col"><label class="form-label">Priority</label><select name="priority" class="form-select"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col"><label class="form-label">Start</label><input type="date" name="timeline_start" class="form-control"></div>
                        <div class="col"><label class="form-label">End</label><input type="date" name="timeline_end" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" name="action" value="save" class="btn btn-primary">Create</button></div>
            </form>
        </div>
    </div>
</div>

<?php elseif ($action === 'view' && $projectData): ?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <nav style="--bs-breadcrumb-divider: '>';" class="breadcrumb">
            <a class="breadcrumb-item" href="?page=projects">Projects</a>
            <span class="breadcrumb-item active"><?php echo sanitize($projectData['name']); ?></span>
        </nav>
        <h3><?php echo sanitize($projectData['name']); ?> <small class="text-muted"><?php echo sanitize($projectData['code']); ?></small></h3>
    </div>
    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#checkinModal"><i class="fas fa-plus me-1"></i> Update Score</button>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <p class="text-muted mb-1">Overall Score</p>
                <?php if ($projectData['latest_score']): ?>
                <span class="score-badge score-<?php echo $projectData['latest_score']['rag_status']; ?>" style="width:80px;height:80px;font-size:28px;"><?php echo number_format($projectData['latest_score']['overall_score'], 0); ?></span>
                <?php else: ?><span class="badge bg-secondary" style="width:80px;height:80px;font-size:28px;line-height:56px;">N/A</span><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-9">
        <div class="row">
            <div class="col-md-4 mb-2"><div class="card"><div class="card-body"><small class="text-muted">Owner</small><br><strong><?php echo sanitize($projectData['owner_name']); ?></strong></div></div></div>
            <div class="col-md-4 mb-2"><div class="card"><div class="card-body"><small class="text-muted">Timeline</small><br><strong><?php echo formatDate($projectData['timeline_start']); ?> - <?php echo formatDate($projectData['timeline_end']); ?></strong></div></div></div>
            <div class="col-md-4 mb-2"><div class="card"><div class="card-body"><small class="text-muted">Status</small><br><span class="status-badge status-<?php echo $projectData['status']; ?>"><?php echo ucfirst($projectData['status']); ?></span></div></div></div>
        </div>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#risks">Risks</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#team">Team</a></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="risks">
        <table class="table"><thead><tr><th>Risk</th><th>Severity</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($projectData['risks'] as $r): ?>
                <tr><td><strong><?php echo sanitize($r['title']); ?></strong></td><td><span class="badge bg-<?php echo $r['severity'] === 'critical' ? 'danger' : 'warning'; ?>"><?php echo ucfirst($r['severity']); ?></span></td><td><span class="status-badge status-<?php echo $r['check']; ?>"><?php echo ucfirst($r['check']); ?></span></td></tr>
                <?php endforeach; ?>
                <?php if (empty($projectData['risks'])): ?><tr><td colspan="3" class="text-muted text-center">No risks</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="tab-pane fade" id="team">
        <div class="row">
            <?php foreach ($projectData['team'] as $m): ?>
            <div class="col-md-3 mb-2"><div class="card"><div class="card-body text-center"><div style="width:40px;height:40px;background:var(--primary);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto;"><?php echo strtoupper(substr($m['full_name'], 0, 1)); ?></div><strong><?php echo sanitize($m['full_name']); ?></strong><br><small class="text-muted"><?php echo sanitize($m['project_role']); ?></small></div></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="checkinModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Update Score</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="modal-body">
                    <p class="text-muted">Score check-in functionality - use API or manual entry</p>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
