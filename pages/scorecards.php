<?php
if (!isPMOwner()) { echo '<div class="alert alert-danger">Access denied</div>'; return; }

$scoreCard = new ScoreCard();
$orgId = $_SESSION['organization_id'] ?? 1;
$templates = $scoreCard->getTemplates($orgId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_template'])) {
    $id = $scoreCard->createTemplate([
        'organization_id' => $orgId,
        'name' => $_POST['name'],
        'description' => $_POST['description'],
        'is_default' => isset($_POST['is_default']) ? 1 : 0,
        'created_by' => $_SESSION['user_id']
    ]);
    echo '<div class="alert alert-success">Template created!</div>';
    $templates = $scoreCard->getTemplates($orgId);
}
?>
<div class="d-flex justify-content-end mb-4">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#templateModal"><i class="fas fa-plus me-1"></i> New Template</button>
</div>

<div class="row">
    <?php foreach ($templates as $tpl): ?>
    <div class="col-md-6 mb-3">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between">
                <h5 class="mb-0"><?php echo sanitize($tpl['name']); ?><?php if ($tpl['is_default']): ?> <span class="badge bg-primary">Default</span><?php endif; ?></h5>
            </div>
            <div class="card-body">
                <p class="text-muted"><?php echo sanitize($tpl['description']); ?></p>
                <?php $metrics = $scoreCard->getMetrics($tpl['id']); ?>
                <small class="text-muted"><?php echo count($metrics); ?> metrics</small>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="modal fade" id="templateModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">New Template</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="save_template" value="1">
                    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                    <div class="form-check"><input type="checkbox" name="is_default" class="form-check-input" id="isDefault"><label class="form-check-label" for="isDefault">Set as default</label></div>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create</button></div>
            </form>
        </div>
    </div>
</div>
