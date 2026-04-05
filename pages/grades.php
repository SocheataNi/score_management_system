<?php
require_once __DIR__ . '/../classes/Grade.php';
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Class.php';

// Role-based access control - only teachers and admins can manage grades
$currentRole = $_SESSION['role'] ?? '';
$canManageGrades = in_array($currentRole, ['admin', 'teacher']);

$grade = new Grade();
$student = new Student();
$classModel = new ClassModel();

$orgId = $_SESSION['organization_id'] ?? 1;
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

// Get current academic year and semester
$academicYear = $_GET['academic_year'] ?? '2025-2026';
$semester = $_GET['semester'] ?? '1';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageGrades) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif ($action === 'save') {
        // Validate required fields
        if (empty($_POST['student_id']) || empty($_POST['class_id']) || 
            !is_numeric($_POST['score']) || !is_numeric($_POST['max_score'])) {
            echo '<div class="alert alert-danger">Invalid input: Please fill all required fields with valid values</div>';
        } elseif (intval($_POST['student_id']) <= 0 || intval($_POST['class_id']) <= 0) {
            echo '<div class="alert alert-danger">Invalid input: Please select valid student and class</div>';
        } elseif (floatval($_POST['score']) < 0 || floatval($_POST['score']) > floatval($_POST['max_score'])) {
            echo '<div class="alert alert-danger">Invalid input: Score must be between 0 and max score</div>';
        } else {
            $data = [
                'student_id' => intval($_POST['student_id']),
                'class_id' => intval($_POST['class_id']),
                'academic_year' => $_POST['academic_year'],
                'semester' => $_POST['semester'],
                'subject' => sanitize($_POST['subject']),
                'score_type' => $_POST['score_type'],
                'score' => floatval($_POST['score']),
                'max_score' => floatval($_POST['max_score']),
                'weight' => floatval($_POST['weight'] ?? 1.0),
                'graded_by' => $_SESSION['user_id'],
                'notes' => sanitize($_POST['notes'] ?? '')
            ];
            
            $grade->create($data);
            echo '<div class="alert alert-success">Grade added successfully!</div>';
            $action = 'list';
        }
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    if (!$canManageGrades) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } else {
        $result = $grade->delete($_GET['id']);
        if ($result) {
            echo '<div class="alert alert-success">Grade deleted successfully!</div>';
        } else {
            echo '<div class="alert alert-danger">Failed to delete grade. Please try again.</div>';
        }
    }
    $action = 'list';
}

// Get data for different views
// Only admin and teacher can view all grades; students can only view their own
$viewStudentId = null;
if ($currentRole === 'student') {
    // Students can only view their own grades - need to get student_id from session or user data
    $viewStudentId = $_SESSION['user_id'] ?? null;
} elseif (!$canManageGrades && $currentRole !== 'student') {
    echo '<div class="alert alert-danger">Access denied. You do not have permission to view grades.</div>';
    return;
}

$students = $student->getAll($orgId);
$classes = $classModel->getAll($orgId);
$grades = [];
$studentId = $_GET['student_id'] ?? $viewStudentId;
$gradesError = '';

// Only fetch grades if a student is selected
if ($studentId) {
    // Authorization check: teachers can only view grades for students in their organization
    if ($canManageGrades) {
        $selectedStudent = $student->getById($studentId);
        if (!$selectedStudent || $selectedStudent['organization_id'] != $orgId) {
            echo '<div class="alert alert-danger">Access denied. Student not found in your organization.</div>';
            $grades = [];
        } else {
            try {
                $grades = $grade->getByStudent($studentId, $academicYear, $semester);
            } catch (Exception $e) {
                $grades = [];
                $gradesError = 'Grades table not found. Please run the database upgrade script: <a href="fix_database.php" class="alert-link">fix_database.php</a>';
            }
        }
    } else {
        // For non-managers (students, parents), ensure they can only view own grades
        if ($currentRole === 'student' && $studentId != $_SESSION['user_id']) {
            echo '<div class="alert alert-danger">Access denied. You can only view your own grades.</div>';
            $grades = [];
        } else {
            try {
                $grades = $grade->getByStudent($studentId, $academicYear, $semester);
            } catch (Exception $e) {
                $grades = [];
                $gradesError = 'Grades table not found. Please run the database upgrade script: <a href="fix_database.php" class="alert-link">fix_database.php</a>';
            }
        }
    }
} elseif ($canManageGrades) {
    try {
        $grades = $grade->getByOrganization($orgId, $academicYear, $semester);
    } catch (Exception $e) {
        $grades = [];
        $gradesError = 'Grades table not found. Please run the database upgrade script: <a href="fix_database.php" class="alert-link">fix_database.php</a>';
    }
}
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <h4><i class="fas fa-star me-2"></i>Grades Management</h4>
    </div>
    <?php if ($canManageGrades): ?>
    <div>
        <a href="?page=score" class="btn btn-primary">
            <i class="fas fa-pen-to-square me-1"></i> Add Score
        </a>
    </div>
    <?php endif; ?>
</div>

<?php if ($gradesError): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $gradesError; ?>
    <a href="fix_database.php" class="btn btn-sm btn-warning ms-2">Run Database Upgrade</a>
</div>
<?php endif; ?>

<!-- Filters -->
<form method="GET" class="mb-4">
    <input type="hidden" name="page" value="grades">
    <div class="row">
        <?php if ($canManageGrades): ?>
        <div class="col-md-3">
            <select name="student_id" class="form-select">
                <option value="">All Students</option>
                <?php foreach ($students as $s): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo ($_GET['student_id'] ?? '') == $s['id'] ? 'selected' : ''; ?>>
                    <?php echo sanitize($s['first_name'] . ' ' . $s['last_name']); ?> (<?php echo $s['student_code']; ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2">
            <select name="academic_year" class="form-select">
                <option value="2025-2026" <?php echo $academicYear == '2025-2026' ? 'selected' : ''; ?>>2025-2026</option>
                <option value="2024-2025" <?php echo $academicYear == '2024-2025' ? 'selected' : ''; ?>>2024-2025</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="semester" class="form-select">
                <option value="1" <?php echo $semester == '1' ? 'selected' : ''; ?>>Semester 1</option>
                <option value="2" <?php echo $semester == '2' ? 'selected' : ''; ?>>Semester 2</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
    </div>
</form>

<?php if (empty($grades)): ?>
<div class="alert alert-info">No grades found. Add your first grade!</div>
<?php else: ?>
<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Subject</th>
                    <th>Type</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grades as $g): ?>
                <tr>
                    <td><?php echo sanitize($g['first_name'] . ' ' . $g['last_name']); ?></td>
                    <td><?php echo sanitize($g['class_name'] ?: '-'); ?></td>
                    <td><?php echo sanitize($g['subject']); ?></td>
                    <td><span class="badge bg-info"><?php echo ucfirst($g['score_type']); ?></span></td>
                    <td><strong><?php echo $g['score']; ?>/<?php echo $g['max_score']; ?></strong></td>
                    <td>
                        <?php 
                        $pct = ($g['max_score'] > 0) ? ($g['score'] / $g['max_score']) * 100 : 0;
                        $color = $pct >= 80 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
                        ?>
                        <span class="badge bg-<?php echo $color; ?>"><?php echo number_format($pct, 1); ?>%</span>
                    </td>
                    <td><?php echo formatDate($g['graded_at']); ?></td>
                    <td>
                        <?php if ($canManageGrades): ?>
                        <a href="?page=score&action=edit&id=<?php echo (int) $g['id']; ?>&academic_year=<?php echo urlencode($academicYear); ?>&semester=<?php echo urlencode($semester); ?>" 
                           class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?page=grades&action=delete&id=<?php echo $g['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" 
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Are you sure you want to delete this grade?')">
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

<?php if ($canManageGrades): ?>
<!-- Create Grade Modal -->
<div class="modal fade" id="createModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Grade</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="save">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Student *</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $s): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo sanitize($s['first_name'] . ' ' . $s['last_name']); ?> (<?php echo $s['student_code']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Class *</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>">
                                <?php echo sanitize($c['name']); ?> (<?php echo $c['code']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <select name="academic_year" class="form-select">
                                <option value="2025-2026">2025-2026</option>
                                <option value="2024-2025">2024-2025</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g., Mathematics" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Score Type *</label>
                        <select name="score_type" class="form-select" required>
                            <option value="homework">Homework</option>
                            <option value="quiz">Quiz</option>
                            <option value="midterm">Midterm</option>
                            <option value="final">Final Exam</option>
                            <option value="project">Project</option>
                            <option value="participation">Participation</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Score *</label>
                            <input type="number" name="score" class="form-control" step="0.01" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Max Score</label>
                            <input type="number" name="max_score" class="form-control" value="100" step="0.01">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Weight</label>
                            <input type="number" name="weight" class="form-control" value="1.0" step="0.1">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Grade</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
