<?php
require_once __DIR__ . '/../classes/Subject.php';
require_once __DIR__ . '/../classes/User.php';

$currentRole = $_SESSION['role'] ?? '';
$canManageSubjects = in_array($currentRole, ['admin', 'teacher']);

if (!$canManageSubjects) {
    echo '<div class="alert alert-danger">Access denied</div>';
    return;
}

$subjectModel = new Subject();
$user = new User();

$orgId = $_SESSION['organization_id'] ?? 1;
$currentUserId = $_SESSION['user_id'] ?? null;
$isAdmin = $currentRole === 'admin';
$teacherScopeId = $isAdmin ? null : $currentUserId;
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

$teachers = $user->getByRole($orgId, 'teacher');
$subjects = $subjectModel->getAll($orgId, $teacherScopeId);
$subjectData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif ($action === 'save') {
        try {
            $teacherId = $isAdmin ? (!empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null) : $currentUserId;
            $subjectModel->create([
                'organization_id' => $orgId,
                'teacher_id' => $teacherId,
                'name' => sanitize($_POST['name']),
                'description' => sanitize($_POST['description'] ?? ''),
                'credit_hours' => $_POST['credit_hours'] !== '' ? intval($_POST['credit_hours']) : null,
                'semester' => sanitize($_POST['semester'] ?? ''),
                'is_active' => 1
            ]);
            echo '<div class="alert alert-success">Subject created successfully!</div>';
            $action = 'list';
        } catch (Exception $e) {
            echo '<div class="alert alert-danger">' . sanitize($e->getMessage()) . '</div>';
        }
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $subjectData = $subjectModel->getById(intval($_POST['id']), $orgId);
        if (!$subjectData || (!$isAdmin && (int) $subjectData['teacher_id'] !== (int) $currentUserId)) {
            echo '<div class="alert alert-danger">Access denied</div>';
            $action = 'list';
        } else {
            try {
                $teacherId = $isAdmin ? (!empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null) : $subjectData['teacher_id'];
                $subjectModel->update(intval($_POST['id']), [
                    'teacher_id' => $teacherId,
                    'name' => sanitize($_POST['name']),
                    'description' => sanitize($_POST['description'] ?? ''),
                    'credit_hours' => $_POST['credit_hours'] !== '' ? intval($_POST['credit_hours']) : null,
                    'semester' => sanitize($_POST['semester'] ?? '')
                ]);
                echo '<div class="alert alert-success">Subject updated successfully!</div>';
                $action = 'list';
            } catch (Exception $e) {
                echo '<div class="alert alert-danger">' . sanitize($e->getMessage()) . '</div>';
            }
        }
    }
    
    $subjects = $subjectModel->getAll($orgId, $teacherScopeId);
}

if ($action === 'delete' && isset($_GET['id'])) {
    if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } else {
        $subjectData = $subjectModel->getById(intval($_GET['id']), $orgId);
        if (!$subjectData || (!$isAdmin && (int) $subjectData['teacher_id'] !== (int) $currentUserId)) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            $subjectModel->delete(intval($_GET['id']));
            echo '<div class="alert alert-success">Subject deleted successfully!</div>';
        }
    }
    $action = 'list';
    $subjects = $subjectModel->getAll($orgId, $teacherScopeId);
}

if ($action === 'edit' && isset($_GET['id'])) {
    $subjectData = $subjectModel->getById(intval($_GET['id']), $orgId);
    if (!$subjectData || (!$isAdmin && (int) $subjectData['teacher_id'] !== (int) $currentUserId)) {
        echo '<div class="alert alert-danger">Subject not found or access denied</div>';
        $subjectData = null;
        $action = 'list';
    }
}

$subjectCount = $subjectModel->getCount($orgId, $teacherScopeId);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1"><i class="fas fa-book-open me-2"></i>Subjects</h4>
        <p class="text-muted mb-0">
            <?php echo $isAdmin ? 'Create and assign subjects to teachers.' : 'Manage the subjects assigned to your account.'; ?>
        </p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSubjectModal">
        <i class="fas fa-plus me-1"></i> Add Subject
    </button>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #2563eb;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Active Subjects</p>
                <h3 class="mb-0"><?php echo $subjectCount; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #10b981;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Teachers</p>
                <h3 class="mb-0"><?php echo count($teachers); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #f59e0b;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Scope</p>
                <h6 class="mb-0"><?php echo $isAdmin ? 'Organization-wide' : 'Your subjects only'; ?></h6>
            </div>
        </div>
    </div>
</div>

<?php if (empty($subjects)): ?>
<div class="alert alert-info">No subjects found yet. Add your first subject.</div>
<?php else: ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Credit Hours</th>
                    <th>Semester</th>
                    <th>Description</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                <tr>
                    <td>
                        <strong><?php echo sanitize($subject['name']); ?></strong>
                    </td>
                    <td><?php echo sanitize($subject['teacher_name'] ?: 'Unassigned'); ?></td>
                    <td><?php echo $subject['credit_hours'] !== null ? intval($subject['credit_hours']) : '-'; ?></td>
                    <td><?php echo sanitize($subject['semester'] ?: '-'); ?></td>
                    <td><?php echo sanitize($subject['description'] ?: '-'); ?></td>
                    <td class="text-end">
                        <a href="?page=subjects&action=edit&id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?page=subjects&action=delete&id=<?php echo $subject['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this subject?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="createSubjectModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Subject</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="save">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="mb-3">
                        <label class="form-label">Teacher</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>"><?php echo sanitize($teacher['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Credit Hours</label>
                            <input type="number" name="credit_hours" class="form-control" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <input type="text" name="semester" class="form-control" placeholder="e.g., Semester 1">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($action === 'edit' && $subjectData): ?>
<div class="modal fade show" id="editSubjectModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Subject</h5>
                <a href="?page=subjects" class="btn-close"></a>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo $subjectData['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" name="name" class="form-control" value="<?php echo sanitize($subjectData['name']); ?>" required>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="mb-3">
                        <label class="form-label">Teacher</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>" <?php echo (int) $teacher['id'] === (int) $subjectData['teacher_id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($teacher['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Credit Hours</label>
                            <input type="number" name="credit_hours" class="form-control" min="0" value="<?php echo $subjectData['credit_hours'] !== null ? intval($subjectData['credit_hours']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <input type="text" name="semester" class="form-control" value="<?php echo sanitize($subjectData['semester']); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo sanitize($subjectData['description']); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="?page=subjects" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
