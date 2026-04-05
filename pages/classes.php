<?php
require_once __DIR__ . '/../classes/Class.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Student.php';

$classModel = new ClassModel();
$user = new User();
$student = new Student();

$orgId = $_SESSION['organization_id'] ?? 1;
$currentRole = $_SESSION['role'] ?? '';
$canManageClasses = in_array($currentRole, ['admin', 'teacher']);
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif ($action === 'save') {
        if (!$canManageClasses) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            $data = [
                'organization_id' => $orgId,
                'name' => $_POST['name'],
                'code' => strtoupper($_POST['code']),
                'description' => $_POST['description'],
                'teacher_id' => $_POST['teacher_id'] ?: null,
                'room' => $_POST['room'],
                'schedule' => $_POST['schedule'],
                'academic_year' => $_POST['academic_year'],
                'semester' => $_POST['semester']
            ];
            
            $existing = $classModel->getByCode($data['code']);
            if ($existing) {
                echo '<div class="alert alert-danger">Class code already exists!</div>';
            } else {
                $classModel->create($data);
                echo '<div class="alert alert-success">Class created successfully!</div>';
                $action = 'list';
            }
        }
    } elseif ($action === 'update' && isset($_POST['id'])) {
        if (!$canManageClasses) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            $data = [
                'name' => $_POST['name'],
                'description' => $_POST['description'],
                'teacher_id' => $_POST['teacher_id'] ?: null,
                'room' => $_POST['room'],
                'schedule' => $_POST['schedule'],
                'academic_year' => $_POST['academic_year'],
                'semester' => $_POST['semester']
            ];
            $classModel->update($_POST['id'], $data);
            echo '<div class="alert alert-success">Class updated successfully!</div>';
            $action = 'list';
        }
    } elseif ($action === 'add_student' && isset($_POST['class_id'])) {
        if (!$canManageClasses) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            $studentId = intval($_POST['student_id']);
            $classId = intval($_POST['class_id']);
            
            try {
                $classModel->addStudent($classId, $studentId);
                echo '<div class="alert alert-success">Student added to class!</div>';
            } catch (Exception $e) {
                echo '<div class="alert alert-warning">' . sanitize($e->getMessage()) . '</div>';
            }
            
            $action = 'view';
            $_GET['id'] = $classId;
        }
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    if (!$canManageClasses) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } else {
        $classModel->delete($_GET['id']);
        echo '<div class="alert alert-success">Class deleted successfully!</div>';
    }
    $action = 'list';
}

// Handle remove student
if ($action === 'remove_student' && isset($_GET['class_id']) && isset($_GET['student_id'])) {
    if (!$canManageClasses) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } else {
        $classModel->removeStudent($_GET['class_id'], $_GET['student_id']);
        echo '<div class="alert alert-success">Student removed from class!</div>';
    }
    $action = 'view';
    $_GET['id'] = $_GET['class_id'];
}

$classes = $classModel->getAll($orgId);
$users = $user->getAll($orgId);
$allStudents = $student->getAll($orgId);

if ($action === 'view' && isset($_GET['id'])) {
    $classData = $classModel->getById($_GET['id']);
    if (!$classData) {
        echo '<div class="alert alert-danger">Class not found</div>';
        $action = 'list';
    } else {
        $classStudents = $classModel->getStudents($_GET['id']);
    }
}
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between mb-4">
    <h4><i class="fas fa-chalkboard me-2"></i> Classes</h4>
    <?php if ($canManageClasses): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
        <i class="fas fa-plus me-1"></i> New Class
    </button>
    <?php endif; ?>
</div>

<?php if (empty($classes)): ?>
<div class="alert alert-info">No classes found. Create your first class!</div>
<?php else: ?>
<div class="row">
    <?php foreach ($classes as $c): ?>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><?php echo sanitize($c['name']); ?></h5>
                <p class="card-text text-muted mb-1">
                    <small><i class="fas fa-code me-1"></i><?php echo sanitize($c['code']); ?></small>
                </p>
                <?php if ($c['teacher_name']): ?>
                <p class="card-text mb-1">
                    <small><i class="fas fa-user me-1"></i><?php echo sanitize($c['teacher_name']); ?></small>
                </p>
                <?php endif; ?>
                <?php if ($c['room']): ?>
                <p class="card-text mb-1">
                    <small><i class="fas fa-door me-1"></i><?php echo sanitize($c['room']); ?></small>
                </p>
                <?php endif; ?>
                <p class="card-text">
                    <span class="badge bg-info"><?php echo $classModel->getStudentCount($c['id']); ?> Students</span>
                </p>
            </div>
            <div class="card-footer bg-white border-top-0">
                <a href="?page=classes&action=view&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-eye"></i> View
                </a>
                <?php if ($canManageClasses): ?>
                <a href="?page=classes&action=delete&id=<?php echo $c['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" 
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Are you sure you want to delete this class?')">
                    <i class="fas fa-trash"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($canManageClasses): ?>
<!-- Create Class Modal -->
<div class="modal fade" id="createModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Class</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="save">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Class Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Class Code *</label>
                        <input type="text" name="code" class="form-control" placeholder="e.g., CS101" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Teacher</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($users as $u): ?>
                            <option value="<?php echo $u['id']; ?>"><?php echo sanitize($u['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room</label>
                            <input type="text" name="room" class="form-control" placeholder="e.g., Room 101">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Schedule</label>
                            <input type="text" name="schedule" class="form-control" placeholder="e.g., Mon/Wed 9AM-11AM">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" placeholder="e.g., 2025-2026">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="">-- Select --</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="Summer">Summer</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Class</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php elseif ($action === 'view' && $classData): ?>
<div class="mb-4">
    <a href="?page=classes" class="btn btn-outline-secondary btn-sm mb-3">
        <i class="fas fa-arrow-left me-1"></i> Back to Classes
    </a>
</div>

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Class Details</h5>
            </div>
            <div class="card-body">
                <h4><?php echo sanitize($classData['name']); ?></h4>
                <p class="text-muted"><?php echo sanitize($classData['code']); ?></p>
                
                <?php if ($classData['description']): ?>
                <p><?php echo sanitize($classData['description']); ?></p>
                <?php endif; ?>
                
                <hr>
                <p><strong><i class="fas fa-user me-2"></i>Teacher:</strong> <?php echo $classData['teacher_name'] ?: 'Not assigned'; ?></p>
                <p><strong><i class="fas fa-door me-2"></i>Room:</strong> <?php echo sanitize($classData['room'] ?: '-'); ?></p>
                <p><strong><i class="fas fa-calendar me-2"></i>Schedule:</strong> <?php echo sanitize($classData['schedule'] ?: '-'); ?></p>
                <p><strong><i class="fas fa-calendar-alt me-2"></i>Academic Year:</strong> <?php echo sanitize($classData['academic_year'] ?: '-'); ?></p>
                <p><strong><i class="fas fa-clock me-2"></i>Semester:</strong> <?php echo sanitize($classData['semester'] ?: '-'); ?></p>
                
                <?php if ($canManageClasses): ?>
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editModal">
                    <i class="fas fa-edit me-1"></i> Edit Details
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Students (<?php echo count($classStudents); ?>)</h5>
                <?php if ($canManageClasses): ?>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus me-1"></i> Add Student
                </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($classStudents)): ?>
                <p class="text-muted text-center py-4">No students in this class yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student Code</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Enrolled Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classStudents as $s): ?>
                            <tr>
                                <td><?php echo sanitize($s['student_code']); ?></td>
                                <td><?php echo sanitize($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                <td><?php echo sanitize($s['email'] ?: '-'); ?></td>
                                <td><?php echo formatDate($s['enrolled_at']); ?></td>
                                <td>
                                    <?php if ($canManageClasses): ?>
                                    <a href="?page=classes&action=remove_student&class_id=<?php echo $classData['id']; ?>&student_id=<?php echo $s['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Remove this student from class?')">
                                        <i class="fas fa-times"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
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

<?php if ($canManageClasses): ?>
<!-- Edit Class Modal -->
<div class="modal fade" id="editModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Class</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo $classData['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Class Name *</label>
                        <input type="text" name="name" class="form-control" value="<?php echo sanitize($classData['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?php echo sanitize($classData['description']); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Teacher</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($users as $u): ?>
                            <option value="<?php echo $u['id']; ?>" <?php echo $u['id'] == $classData['teacher_id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($u['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room</label>
                            <input type="text" name="room" class="form-control" value="<?php echo sanitize($classData['room']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Schedule</label>
                            <input type="text" name="schedule" class="form-control" value="<?php echo sanitize($classData['schedule']); ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" value="<?php echo sanitize($classData['academic_year']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="">-- Select --</option>
                                <option value="1" <?php echo $classData['semester'] == '1' ? 'selected' : ''; ?>>Semester 1</option>
                                <option value="2" <?php echo $classData['semester'] == '2' ? 'selected' : ''; ?>>Semester 2</option>
                                <option value="Summer" <?php echo $classData['semester'] == 'Summer' ? 'selected' : ''; ?>>Summer</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Student to Class</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="add_student">
                <input type="hidden" name="class_id" value="<?php echo $classData['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select Student *</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($allStudents as $s): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo sanitize($s['student_code'] . ' - ' . $s['first_name'] . ' ' . $s['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (empty($allStudents)): ?>
                    <div class="alert alert-warning">
                        No students available. <a href="?page=students">Create students first</a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
