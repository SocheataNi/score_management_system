<?php
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Class.php';
require_once __DIR__ . '/../classes/Attendance.php';

$student = new Student();
$classModel = new ClassModel();
$attendance = new Attendance();

$orgId = $_SESSION['organization_id'] ?? 1;
$currentRole = $_SESSION['role'] ?? '';
$canManageStudents = in_array($currentRole, ['admin', 'teacher']);
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif ($action === 'save') {
        if (!$canManageStudents) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            $studentCode = strtoupper($_POST['student_code']);
            $password = $_POST['password'] ?? '';
            
            if (!preg_match('/^[A-Z0-9]{3,20}$/', $studentCode)) {
                echo '<div class="alert alert-danger">Invalid student code format! Use 3-20 alphanumeric characters.</div>';
            } elseif (empty($_POST['first_name']) || empty($_POST['last_name'])) {
                echo '<div class="alert alert-danger">First name and last name are required!</div>';
            } elseif (!empty($password) && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
                echo '<div class="alert alert-danger">Password must be at least 8 characters with uppercase, lowercase, number, and special character!</div>';
            } else {
                $data = [
                    'organization_id' => $orgId,
                    'student_code' => $studentCode,
                    'first_name' => $_POST['first_name'],
                    'last_name' => $_POST['last_name'],
                    'email' => $_POST['email'],
                    'phone' => $_POST['phone'],
                    'date_of_birth' => $_POST['date_of_birth'] ?: null,
                    'gender' => $_POST['gender'] ?? 'male',
                    'address' => $_POST['address'],
                    'guardian_name' => $_POST['guardian_name'],
                    'guardian_phone' => $_POST['guardian_phone']
                ];
                
                $data['password_hash'] = password_hash(!empty($password) ? $password : $studentCode . '123', PASSWORD_DEFAULT);
                
                $existing = $student->getByCode($data['student_code']);
                if ($existing) {
                    echo '<div class="alert alert-danger">Student code already exists!</div>';
                } else {
                    $newStudentId = $student->createAndGetId($data);
                    header('Location: ?page=students&action=view&id=' . $newStudentId);
                    exit;
                }
            }
        }
    } elseif ($action === 'update' && isset($_POST['id'])) {
        // Validate student ID
        if (!is_numeric($_POST['id']) || intval($_POST['id']) <= 0) {
            echo '<div class="alert alert-danger">Invalid student ID</div>';
        } elseif (!$canManageStudents) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            $data = [
                'first_name' => $_POST['first_name'],
                'last_name' => $_POST['last_name'],
                'email' => $_POST['email'],
                'phone' => $_POST['phone'],
                'date_of_birth' => $_POST['date_of_birth'] ?: null,
                'gender' => $_POST['gender'] ?? 'male',
                'address' => $_POST['address'],
                'guardian_name' => $_POST['guardian_name'],
                'guardian_phone' => $_POST['guardian_phone']
            ];
            
            // Handle password update if provided
            if (!empty($_POST['password'])) {
                if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $_POST['password'])) {
                    echo '<div class="alert alert-danger">Password must be at least 8 characters with uppercase, lowercase, number, and special character!</div>';
                } else {
                    $data['password_hash'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                }
            }
            
            $student->update(intval($_POST['id']), $data);
            echo '<div class="alert alert-success">Student updated successfully!</div>';
            $action = 'list';
        }
    } elseif ($action === 'attendance' && isset($_POST['record_attendance'])) {
        if (!$canManageStudents) {
            echo '<div class="alert alert-danger">Access denied</div>';
        } else {
            try {
                $attendance->record([
                    'student_id' => intval($_POST['student_id']),
                    'class_id' => intval($_POST['class_id']),
                    'date' => $_POST['date'],
                    'status' => $_POST['status'],
                    'notes' => $_POST['notes'],
                    'recorded_by' => $_SESSION['user_id']
                ]);
                echo '<div class="alert alert-success">Attendance recorded!</div>';
            } catch (Exception $e) {
                echo '<div class="alert alert-warning">Attendance system not available. Please run the database upgrade.</div>';
            }
        }
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    if (!$canManageStudents) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } else {
        $student->delete($_GET['id']);
        echo '<div class="alert alert-success">Student deleted successfully!</div>';
    }
    $action = 'list';
}

$students = $student->getAll($orgId);
$search = $_GET['search'] ?? '';
if ($search) {
    $students = $student->search($search, $orgId);
}

if ($action === 'view' && isset($_GET['id'])) {
    $studentData = $student->getById($_GET['id']);
    if (!$studentData) {
        echo '<div class="alert alert-danger">Student not found</div>';
        $action = 'list';
    } else {
        $studentClasses = $student->getClasses($_GET['id']);
    }
}
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <h4><i class="fas fa-user-graduate me-2"></i> Students</h4>
    </div>
    <div>
        <?php if ($canManageStudents): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="fas fa-plus me-1"></i> New Student
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Search -->
<form method="GET" class="mb-4">
    <input type="hidden" name="page" value="students">
    <div class="input-group" style="max-width: 400px;">
        <input type="text" name="search" class="form-control" placeholder="Search by name, code, or email..." value="<?php echo sanitize($search); ?>">
        <button type="submit" class="btn btn-outline-secondary">
            <i class="fas fa-search"></i>
        </button>
        <?php if ($search): ?>
        <a href="?page=students" class="btn btn-outline-danger">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($students)): ?>
<div class="alert alert-info">No students found.<?php echo $search ? ' Try a different search term.' : ' Create your first student!'; ?></div>
<?php else: ?>
<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Student Code</th>
                    <th>Name</th>
                    <th>Class</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Gender</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                <tr>
                    <td><strong><?php echo sanitize($s['student_code']); ?></strong></td>
                    <td><?php echo sanitize($s['first_name'] . ' ' . $s['last_name']); ?></td>
                    <td><?php echo sanitize($s['class_name'] ?: '-'); ?></td>
                    <td><?php echo sanitize($s['email'] ?: '-'); ?></td>
                    <td><?php echo sanitize($s['phone'] ?: '-'); ?></td>
                    <td><?php echo ucfirst($s['gender']); ?></td>
                    <td>
                        <a href="?page=students&action=view&id=<?php echo $s['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye"></i>
                        </a>
                        <?php if ($canManageStudents): ?>
                        <a href="?page=students&action=delete&id=<?php echo $s['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" 
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Are you sure you want to delete this student?')">
                            <i class="fas fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($canManageStudents): ?>
<!-- Create Student Modal -->
<div class="modal fade" id="createModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Student</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="save">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Student Code *</label>
                            <input type="text" name="student_code" class="form-control" placeholder="e.g., STU001" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Leave blank for default ([code]123)">
                            <small class="text-muted">Default: [student_code]123</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <hr>
                    <h6>Guardian Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Guardian Name</label>
                            <input type="text" name="guardian_name" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Guardian Phone</label>
                            <input type="text" name="guardian_phone" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php elseif ($action === 'view' && $studentData): ?>
<?php
$studentClasses = $student->getClasses($_GET['id']);
$studentAttendance = [];
$attendanceHistory = [];
try {
    $studentAttendance = $attendance->getStudentSummary($_GET['id']);
    $attendanceHistory = $attendance->getByStudent($_GET['id']);
} catch (Exception $e) {
    // Table doesn't exist yet
}
$activeTab = $_GET['tab'] ?? 'classes';
?>
<div class="mb-4">
    <a href="?page=students" class="btn btn-outline-secondary btn-sm mb-3">
        <i class="fas fa-arrow-left me-1"></i> Back to Students
    </a>
</div>

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Student Details</h5>
            </div>
            <div class="card-body">
                <h4><?php echo sanitize($studentData['first_name'] . ' ' . $studentData['last_name']); ?></h4>
                <p class="text-muted"><?php echo sanitize($studentData['student_code']); ?></p>
                
                <hr>
                <p><strong><i class="fas fa-envelope me-2"></i>Email:</strong> <?php echo sanitize($studentData['email'] ?: '-'); ?></p>
                <p><strong><i class="fas fa-phone me-2"></i>Phone:</strong> <?php echo sanitize($studentData['phone'] ?: '-'); ?></p>
                <p><strong><i class="fas fa-venus-mars me-2"></i>Gender:</strong> <?php echo ucfirst($studentData['gender']); ?></p>
                <p><strong><i class="fas fa-birthday-cake me-2"></i>Date of Birth:</strong> <?php echo $studentData['date_of_birth'] ? formatDate($studentData['date_of_birth']) : '-'; ?></p>
                <p><strong><i class="fas fa-map-marker-alt me-2"></i>Address:</strong> <?php echo sanitize($studentData['address'] ?: '-'); ?></p>
                
                <hr>
                <h6>Guardian Information</h6>
                <p><strong><i class="fas fa-user me-2"></i>Name:</strong> <?php echo sanitize($studentData['guardian_name'] ?: '-'); ?></p>
                <p><strong><i class="fas fa-phone me-2"></i>Phone:</strong> <?php echo sanitize($studentData['guardian_phone'] ?: '-'); ?></p>
                
                <?php if ($canManageStudents): ?>
                <button class="btn btn-outline-primary btn-sm mt-3" data-bs-toggle="modal" data-bs-target="#editModal">
                    <i class="fas fa-edit me-1"></i> Edit Details
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <!-- Tabs -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab === 'classes' ? 'active' : ''; ?>" href="?page=students&action=view&id=<?php echo $_GET['id']; ?>&tab=classes">
                    <i class="fas fa-book me-1"></i> Classes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab === 'attendance' ? 'active' : ''; ?>" href="?page=students&action=view&id=<?php echo $_GET['id']; ?>&tab=attendance">
                    <i class="fas fa-calendar-check me-1"></i> Attendance
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab === 'scores' ? 'active' : ''; ?>" href="?page=students&action=view&id=<?php echo $_GET['id']; ?>&tab=scores">
                    <i class="fas fa-chart-line me-1"></i> Scores
                </a>
            </li>
        </ul>
        
        <?php if ($activeTab === 'classes'): ?>
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Enrolled Classes (<?php echo count($studentClasses); ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($studentClasses)): ?>
                <p class="text-muted text-center py-4">This student is not enrolled in any class yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Class Code</th>
                                <th>Class Name</th>
                                <th>Teacher</th>
                                <th>Room</th>
                                <th>Enrolled Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($studentClasses as $c): ?>
                            <tr>
                                <td><?php echo sanitize($c['code']); ?></td>
                                <td><?php echo sanitize($c['name']); ?></td>
                                <td><?php echo sanitize($c['teacher_name'] ?: '-'); ?></td>
                                <td><?php echo sanitize($c['room'] ?: '-'); ?></td>
                                <td><?php echo formatDate($c['enrolled_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php elseif ($activeTab === 'attendance'): ?>
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Attendance Summary</h5>
                <?php if ($canManageStudents): ?>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#attendanceModal">
                    <i class="fas fa-plus me-1"></i> Record Attendance
                </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($studentAttendance)): ?>
                <p class="text-muted text-center py-4">No attendance records yet.</p>
                <?php else: ?>
                <div class="row mb-4">
                    <?php foreach ($studentAttendance as $att): ?>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6 class="text-muted"><?php echo sanitize($att['class_name'] ?? 'Class #' . $att['class_id']); ?></h6>
                                <?php 
                                $total = $att['present'] + $att['absent'] + $att['late'] + $att['excused'];
                                $pct = $total > 0 ? round(($att['present'] + $att['late']) / $total * 100, 1) : 0;
                                $color = $pct >= 80 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
                                ?>
                                <h3 class="text-<?php echo $color; ?>"><?php echo $pct; ?>%</h3>
                                <small class="text-muted">
                                    P: <?php echo $att['present']; ?> | A: <?php echo $att['absent']; ?> | L: <?php echo $att['late']; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <h6>Recent Attendance</h6>
                <?php if (empty($attendanceHistory)): ?>
                <p class="text-muted">No attendance history</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Date</th><th>Class</th><th>Status</th><th>Notes</th></tr></thead>
                        <tbody>
                            <?php foreach (array_slice($attendanceHistory, 0, 10) as $h): ?>
                            <tr>
                                <td><?php echo formatDate($h['date']); ?></td>
                                <td><?php echo sanitize($h['class_name'] ?? '-'); ?></td>
                                <td>
                                    <?php 
                                    $statusClass = ['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$h['status']] ?? 'secondary'; ?>">
                                        <?php echo ucfirst($h['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo sanitize($h['notes'] ?: '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Attendance Modal -->
        <div class="modal fade" id="attendanceModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Record Attendance</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="attendance">
                        <input type="hidden" name="record_attendance" value="1">
                        <input type="hidden" name="student_id" value="<?php echo $_GET['id']; ?>">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Class</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">Select Class</option>
                                    <?php foreach ($studentClasses as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo sanitize($c['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="present">Present</option>
                                    <option value="absent">Absent</option>
                                    <option value="late">Late</option>
                                    <option value="excused">Excused</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <?php elseif ($activeTab === 'scores'): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Score History</h5>
            </div>
            <div class="card-body">
                <p class="text-muted text-center py-4">Score history will appear here when projects/assignments are graded.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canManageStudents): ?>
<!-- Edit Student Modal -->
<div class="modal fade" id="editModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo $studentData['id']; ?>">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo sanitize($studentData['first_name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo sanitize($studentData['last_name']); ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="male" <?php echo $studentData['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $studentData['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo $studentData['gender'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?php echo $studentData['date_of_birth']; ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo sanitize($studentData['email']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo sanitize($studentData['phone']); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo sanitize($studentData['address']); ?></textarea>
                    </div>
                    <hr>
                    <h6>Guardian Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Guardian Name</label>
                            <input type="text" name="guardian_name" class="form-control" value="<?php echo sanitize($studentData['guardian_name']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Guardian Phone</label>
                            <input type="text" name="guardian_phone" class="form-control" value="<?php echo sanitize($studentData['guardian_phone']); ?>">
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
<?php endif; ?>
<?php endif; ?>
