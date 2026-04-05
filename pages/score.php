<?php
require_once __DIR__ . '/../classes/Grade.php';
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Class.php';
require_once __DIR__ . '/../classes/Subject.php';

$currentRole = $_SESSION['role'] ?? '';
$canManageScores = in_array($currentRole, ['admin', 'teacher']);

if (!$canManageScores) {
    echo '<div class="alert alert-danger">Access denied</div>';
    return;
}

$grade = new Grade();
$student = new Student();
$classModel = new ClassModel();
$subjectModel = new Subject();

$orgId = $_SESSION['organization_id'] ?? 1;
$currentUserId = $_SESSION['user_id'] ?? null;
$action = $_POST['action'] ?? $_GET['action'] ?? 'save';
$academicYear = $_POST['academic_year'] ?? $_GET['academic_year'] ?? '2025-2026';
$semester = $_POST['semester'] ?? $_GET['semester'] ?? '1';
$pageAlert = null;
$editingScore = null;

$allClasses = $classModel->getAll($orgId);
$classes = $allClasses;

if ($currentRole === 'teacher') {
    $teacherClasses = array_values(array_filter($allClasses, function ($classRow) use ($currentUserId) {
        return (int) ($classRow['teacher_id'] ?? 0) === (int) $currentUserId;
    }));

    if (!empty($teacherClasses)) {
        $classes = $teacherClasses;
    }
}

$allStudents = $student->getAll($orgId);
$studentLookup = [];
$allStudentOptions = [];

foreach ($allStudents as $studentRow) {
    $studentLookup[(int) $studentRow['id']] = $studentRow;
    $allStudentOptions[] = [
        'id' => (int) $studentRow['id'],
        'label' => trim($studentRow['first_name'] . ' ' . $studentRow['last_name']) . ' (' . $studentRow['student_code'] . ')'
    ];
}

$subjects = $subjectModel->getAll($orgId, $currentRole === 'teacher' ? $currentUserId : null);
if ($currentRole === 'teacher' && empty($subjects)) {
    $subjects = $subjectModel->getAll($orgId);
}

$studentsByClass = [];
foreach ($classes as $classRow) {
    $classStudents = $classModel->getStudents((int) $classRow['id']);
    $studentsByClass[(string) $classRow['id']] = array_map(function ($studentRow) {
        return [
            'id' => (int) $studentRow['id'],
            'label' => trim($studentRow['first_name'] . ' ' . $studentRow['last_name']) . ' (' . $studentRow['student_code'] . ')'
        ];
    }, $classStudents);
}

$formData = [
    'class_id' => (string) ($_POST['class_id'] ?? $_GET['class_id'] ?? ''),
    'student_id' => (string) ($_POST['student_id'] ?? $_GET['student_id'] ?? ''),
    'academic_year' => $academicYear,
    'semester' => $semester,
    'subject' => trim($_POST['subject'] ?? ''),
    'score' => $_POST['score'] ?? '',
    'max_score' => $_POST['max_score'] ?? '100',
    'notes' => trim($_POST['notes'] ?? '')
];

if ($action === 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $editingScore = $grade->getById((int) $_GET['id'], $orgId);
    $validClassIds = array_map('intval', array_column($classes, 'id'));

    if (!$editingScore) {
        $pageAlert = ['type' => 'danger', 'message' => 'Score not found.'];
        $action = 'save';
    } elseif (!in_array((int) $editingScore['class_id'], $validClassIds, true)) {
        $pageAlert = ['type' => 'danger', 'message' => 'Access denied.'];
        $editingScore = null;
        $action = 'save';
    } else {
        $formData = [
            'class_id' => (string) $editingScore['class_id'],
            'student_id' => (string) $editingScore['student_id'],
            'academic_year' => $editingScore['academic_year'],
            'semester' => $editingScore['semester'],
            'subject' => $editingScore['subject'],
            'score' => $editingScore['score'],
            'max_score' => $editingScore['max_score'],
            'notes' => $editingScore['notes'] ?? ''
        ];
        $academicYear = $formData['academic_year'];
        $semester = $formData['semester'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['save', 'update'], true)) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $pageAlert = ['type' => 'danger', 'message' => 'Invalid token'];
    } else {
        $classId = (int) $formData['class_id'];
        $studentId = (int) $formData['student_id'];
        $scoreValue = is_numeric($formData['score']) ? (float) $formData['score'] : null;
        $maxScoreValue = is_numeric($formData['max_score']) ? (float) $formData['max_score'] : null;
        $validClassIds = array_map('intval', array_column($classes, 'id'));
        $scoreRecord = null;

        if ($action === 'update') {
            $scoreRecord = $grade->getById((int) ($_POST['id'] ?? 0), $orgId);

            if (!$scoreRecord) {
                $pageAlert = ['type' => 'danger', 'message' => 'Score not found.'];
            } elseif (!in_array((int) $scoreRecord['class_id'], $validClassIds, true)) {
                $pageAlert = ['type' => 'danger', 'message' => 'Access denied.'];
            } else {
                $editingScore = $scoreRecord;
            }
        }

        if ($pageAlert) {
            // Keep the form in edit mode when possible.
        } elseif ($classId <= 0 || !in_array($classId, $validClassIds, true)) {
            $pageAlert = ['type' => 'danger', 'message' => 'Please select a valid class.'];
        } elseif ($studentId <= 0 || !isset($studentLookup[$studentId])) {
            $pageAlert = ['type' => 'danger', 'message' => 'Please select a valid student.'];
        } elseif ($formData['subject'] === '') {
            $pageAlert = ['type' => 'danger', 'message' => 'Subject is required.'];
        } elseif ($scoreValue === null || $maxScoreValue === null) {
            $pageAlert = ['type' => 'danger', 'message' => 'Score and max score must be valid numbers.'];
        } elseif ($maxScoreValue <= 0) {
            $pageAlert = ['type' => 'danger', 'message' => 'Max score must be greater than 0.'];
        } elseif ($scoreValue < 0 || $scoreValue > $maxScoreValue) {
            $pageAlert = ['type' => 'danger', 'message' => 'Score must be between 0 and the max score.'];
        } else {
            $classStudentIds = array_map('intval', array_column($studentsByClass[(string) $classId] ?? [], 'id'));

            if (!empty($classStudentIds) && !in_array($studentId, $classStudentIds, true)) {
                $pageAlert = ['type' => 'danger', 'message' => 'The selected student is not enrolled in that class.'];
            } else {
                try {
                    $payload = [
                        'student_id' => $studentId,
                        'class_id' => $classId,
                        'academic_year' => $formData['academic_year'],
                        'semester' => $formData['semester'],
                        'subject' => sanitize($formData['subject']),
                        'score' => $scoreValue,
                        'max_score' => $maxScoreValue,
                        'graded_by' => $currentUserId,
                        'notes' => sanitize($formData['notes'])
                    ];

                    if ($action === 'update' && $scoreRecord) {
                        $payload['score_type'] = $scoreRecord['score_type'];
                        $payload['weight'] = $scoreRecord['weight'];
                        $grade->update((int) $scoreRecord['id'], $payload);
                        $pageAlert = ['type' => 'success', 'message' => 'Score updated successfully.'];
                        $editingScore = null;
                        $action = 'save';
                    } else {
                        $payload['score_type'] = 'quiz';
                        $payload['weight'] = 1.0;
                        $grade->create($payload);
                        $pageAlert = ['type' => 'success', 'message' => 'Score added successfully.'];
                    }

                    $formData['class_id'] = '';
                    $formData['student_id'] = '';
                    $formData['subject'] = '';
                    $formData['score'] = '';
                    $formData['max_score'] = '100';
                    $formData['notes'] = '';
                } catch (Exception $e) {
                    $pageAlert = ['type' => 'danger', 'message' => sanitize($e->getMessage())];
                    if ($scoreRecord) {
                        $editingScore = $scoreRecord;
                    }
                }
            }
        }
    }
}

$selectedClassStudents = [];
if ($formData['class_id'] !== '' && isset($studentsByClass[$formData['class_id']])) {
    $selectedClassStudents = $studentsByClass[$formData['class_id']];
}

$studentOptions = !empty($selectedClassStudents) ? $selectedClassStudents : $allStudentOptions;
$availableStudentCount = !empty($selectedClassStudents) ? count($selectedClassStudents) : count($allStudentOptions);
$recentScores = $grade->getRecentByOrganization($orgId, 12, $academicYear, $semester);
$isEditing = in_array($action, ['edit', 'update'], true) && !empty($editingScore);
?>

<?php if ($pageAlert): ?>
<div class="alert alert-<?php echo sanitize($pageAlert['type']); ?>">
    <?php echo sanitize($pageAlert['message']); ?>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1"><i class="fas fa-pen-to-square me-2"></i>Score Entry</h4>
        <p class="text-muted mb-0">Add a score to a student and review the most recent submissions.</p>
    </div>
    <a href="?page=grades&academic_year=<?php echo urlencode($academicYear); ?>&semester=<?php echo urlencode($semester); ?>" class="btn btn-outline-primary">
        <i class="fas fa-table me-1"></i> View Grades
    </a>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #2563eb;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Classes Ready</p>
                <h3 class="mb-0"><?php echo count($classes); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #10b981;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Students Available</p>
                <h3 class="mb-0"><?php echo $availableStudentCount; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #f59e0b;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Recent Entries</p>
                <h3 class="mb-0"><?php echo count($recentScores); ?></h3>
            </div>
        </div>
    </div>
</div>

<?php if (empty($classes)): ?>
<div class="alert alert-warning">No classes are available yet. Create a class before adding scores.</div>
<?php elseif (empty($allStudentOptions)): ?>
<div class="alert alert-warning">No students are available yet. Add students before recording scores.</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><?php echo $isEditing ? 'Edit Score' : 'Add Student Score'; ?></h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="<?php echo $isEditing ? 'update' : 'save'; ?>">
            <?php if ($isEditing): ?>
            <input type="hidden" name="id" value="<?php echo (int) $editingScore['id']; ?>">
            <?php endif; ?>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Academic Year</label>
                    <select name="academic_year" class="form-select">
                        <option value="2025-2026" <?php echo $formData['academic_year'] === '2025-2026' ? 'selected' : ''; ?>>2025-2026</option>
                        <option value="2024-2025" <?php echo $formData['academic_year'] === '2024-2025' ? 'selected' : ''; ?>>2024-2025</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Semester</label>
                    <select name="semester" class="form-select">
                        <option value="1" <?php echo $formData['semester'] === '1' ? 'selected' : ''; ?>>Semester 1</option>
                        <option value="2" <?php echo $formData['semester'] === '2' ? 'selected' : ''; ?>>Semester 2</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Class *</label>
                    <select name="class_id" id="scoreClassSelect" class="form-select" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $classRow): ?>
                        <option value="<?php echo (int) $classRow['id']; ?>" <?php echo $formData['class_id'] === (string) $classRow['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($classRow['name']); ?> (<?php echo sanitize($classRow['code']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Student *</label>
                    <select name="student_id" id="scoreStudentSelect" class="form-select" required>
                        <option value="">Select Student</option>
                        <?php foreach ($studentOptions as $studentOption): ?>
                        <option value="<?php echo (int) $studentOption['id']; ?>" <?php echo $formData['student_id'] === (string) $studentOption['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($studentOption['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Choose a class first to narrow the student list.</small>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label">Subject *</label>
                    <input type="text" name="subject" class="form-control" list="scoreSubjectOptions" value="<?php echo sanitize($formData['subject']); ?>" placeholder="Type or choose a subject" required>
                    <datalist id="scoreSubjectOptions">
                        <?php foreach ($subjects as $subjectRow): ?>
                        <option value="<?php echo sanitize($subjectRow['name']); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                    <?php if (empty($subjects)): ?>
                    <small class="text-muted">No subjects created yet, so you can type one manually.</small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Score *</label>
                    <input type="number" name="score" class="form-control" min="0" step="0.01" value="<?php echo sanitize($formData['score']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Max Score *</label>
                    <input type="number" name="max_score" class="form-control" min="0.01" step="0.01" value="<?php echo sanitize($formData['max_score']); ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="3" placeholder="Optional note about this score"><?php echo sanitize($formData['notes']); ?></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" <?php echo empty($classes) || empty($allStudentOptions) ? 'disabled' : ''; ?>>
                    <i class="fas fa-save me-1"></i> <?php echo $isEditing ? 'Update Score' : 'Save Score'; ?>
                </button>
                <?php if ($isEditing): ?>
                <a href="?page=score&academic_year=<?php echo urlencode($academicYear); ?>&semester=<?php echo urlencode($semester); ?>" class="btn btn-outline-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Scores</h5>
        <small class="text-muted"><?php echo sanitize($academicYear); ?> / Semester <?php echo sanitize($semester); ?></small>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentScores)): ?>
        <div class="p-4 text-center text-muted">No scores recorded for the selected term yet.</div>
        <?php else: ?>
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
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentScores as $scoreRow): ?>
                    <?php
                    $percentage = ((float) $scoreRow['max_score'] > 0)
                        ? (((float) $scoreRow['score'] / (float) $scoreRow['max_score']) * 100)
                        : 0;
                    $badgeColor = $percentage >= 80 ? 'success' : ($percentage >= 60 ? 'warning' : 'danger');
                    ?>
                    <tr>
                        <td><?php echo sanitize($scoreRow['first_name'] . ' ' . $scoreRow['last_name']); ?></td>
                        <td><?php echo sanitize($scoreRow['class_name'] ?: '-'); ?></td>
                        <td><?php echo sanitize($scoreRow['subject']); ?></td>
                        <td><span class="badge bg-info"><?php echo ucfirst($scoreRow['score_type']); ?></span></td>
                        <td><strong><?php echo number_format((float) $scoreRow['score'], 2); ?>/<?php echo number_format((float) $scoreRow['max_score'], 2); ?></strong></td>
                        <td><span class="badge bg-<?php echo $badgeColor; ?>"><?php echo number_format($percentage, 1); ?>%</span></td>
                        <td><?php echo formatDate($scoreRow['graded_at']); ?></td>
                        <td class="text-end">
                            <a href="?page=score&action=edit&id=<?php echo (int) $scoreRow['id']; ?>&academic_year=<?php echo urlencode($academicYear); ?>&semester=<?php echo urlencode($semester); ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const classSelect = document.getElementById('scoreClassSelect');
    const studentSelect = document.getElementById('scoreStudentSelect');
    const allStudents = <?php echo json_encode($allStudentOptions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const studentsByClass = <?php echo json_encode($studentsByClass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const selectedStudentId = <?php echo json_encode($formData['student_id']); ?>;

    function buildStudentOptions() {
        if (!studentSelect) {
            return;
        }

        const classId = classSelect ? classSelect.value : '';
        const items = classId && Object.prototype.hasOwnProperty.call(studentsByClass, classId)
            ? studentsByClass[classId]
            : allStudents;

        studentSelect.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = items.length ? 'Select Student' : 'No students available';
        studentSelect.appendChild(placeholder);

        items.forEach(function (studentRow) {
            const option = document.createElement('option');
            option.value = String(studentRow.id);
            option.textContent = studentRow.label;
            if (String(studentRow.id) === String(selectedStudentId) || String(studentRow.id) === String(studentSelect.dataset.selectedId || '')) {
                option.selected = true;
            }
            studentSelect.appendChild(option);
        });

        if (!items.some(function (studentRow) { return String(studentRow.id) === String(studentSelect.value); })) {
            studentSelect.value = '';
        }
    }

    if (studentSelect) {
        studentSelect.dataset.selectedId = selectedStudentId;
    }

    buildStudentOptions();

    if (classSelect) {
        classSelect.addEventListener('change', function () {
            if (studentSelect) {
                studentSelect.dataset.selectedId = '';
            }
            buildStudentOptions();
        });
    }
});
</script>
