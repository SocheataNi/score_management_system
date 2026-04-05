<?php
require_once __DIR__ . '/../classes/Timetable.php';
require_once __DIR__ . '/../classes/Class.php';

// Role-based access control - only teachers and admins can manage timetable
$currentRole = $_SESSION['role'] ?? '';
$canManageTimetable = in_array($currentRole, ['admin', 'teacher']);

$timetable = new Timetable();
$classModel = new ClassModel();

$orgId = $_SESSION['organization_id'] ?? 1;
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

// Get current academic year and semester
$academicYear = $_GET['academic_year'] ?? '2025-2026';
$semester = $_GET['semester'] ?? '1';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageTimetable) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif ($action === 'save') {
        // Validate required fields
        if (empty($_POST['class_id']) || !is_numeric($_POST['class_id'])) {
            echo '<div class="alert alert-danger">Invalid class selected</div>';
        } elseif (strtotime($_POST['end_time']) <= strtotime($_POST['start_time'])) {
            echo '<div class="alert alert-danger">End time must be after start time</div>';
        } else {
            $data = [
                'class_id' => intval($_POST['class_id']),
                'day_of_week' => $_POST['day_of_week'],
                'start_time' => $_POST['start_time'],
                'end_time' => $_POST['end_time'],
                'subject' => sanitize($_POST['subject']),
                'room' => sanitize($_POST['room']),
                'teacher_id' => !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null,
                'academic_year' => $_POST['academic_year'],
                'semester' => $_POST['semester']
            ];
            
            $timetable->create($data);
            echo '<div class="alert alert-success">Schedule added successfully!</div>';
            $action = 'list';
        }
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    if (!$canManageTimetable) {
        echo '<div class="alert alert-danger">Access denied</div>';
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } else {
        $result = $timetable->delete($_GET['id']);
        if ($result) {
            echo '<div class="alert alert-success">Schedule deleted successfully!</div>';
        } else {
            echo '<div class="alert alert-danger">Failed to delete schedule. Please try again.</div>';
        }
    }
    $action = 'list';
}

// Get data
$classes = $classModel->getAll($orgId);
$selectedClass = $_GET['class_id'] ?? ($classes[0]['id'] ?? null);
$schedule = $selectedClass ? $timetable->getByClass($selectedClass, $academicYear, $semester) : [];

// Group by day
$scheduleByDay = [];
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
foreach ($days as $day) {
    $scheduleByDay[$day] = array_filter($schedule, function($s) use ($day) {
        return strtolower($s['day_of_week']) === $day;
    });
    usort($scheduleByDay[$day], function($a, $b) {
        return strcmp($a['start_time'], $b['start_time']);
    });
}
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <h4><i class="fas fa-calendar-alt me-2"></i>Class Timetable</h4>
    </div>
    <?php if ($canManageTimetable): ?>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="fas fa-plus me-1"></i> Add Schedule
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Filters -->
<form method="GET" class="mb-4">
    <input type="hidden" name="page" value="timetable">
    <div class="row">
        <div class="col-md-4">
            <select name="class_id" class="form-select" onchange="this.form.submit()">
                <option value="">Select Class</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $selectedClass == $c['id'] ? 'selected' : ''; ?>>
                    <?php echo sanitize($c['name']); ?> (<?php echo $c['code']; ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="academic_year" class="form-select" onchange="this.form.submit()">
                <option value="2025-2026" <?php echo $academicYear == '2025-2026' ? 'selected' : ''; ?>>2025-2026</option>
                <option value="2024-2025" <?php echo $academicYear == '2024-2025' ? 'selected' : ''; ?>>2024-2025</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="semester" class="form-select" onchange="this.form.submit()">
                <option value="1" <?php echo $semester == '1' ? 'selected' : ''; ?>>Semester 1</option>
                <option value="2" <?php echo $semester == '2' ? 'selected' : ''; ?>>Semester 2</option>
            </select>
        </div>
    </div>
</form>

<?php if (!$selectedClass): ?>
<div class="alert alert-info">Please select a class to view its timetable.</div>
<?php else: ?>

<!-- Weekly Timetable -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered timetable-table">
                <thead class="table-light">
                    <tr>
                        <th style="width: 100px;">Time</th>
                        <th>Monday</th>
                        <th>Tuesday</th>
                        <th>Wednesday</th>
                        <th>Thursday</th>
                        <th>Friday</th>
                        <th>Saturday</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Get all unique time slots
                    $timeSlots = [];
                    foreach ($schedule as $s) {
                        $timeSlots[$s['start_time']] = $s['end_time'];
                    }
                    ksort($timeSlots);
                    
                    foreach ($timeSlots as $start => $end): 
                    ?>
                    <tr>
                        <td class="text-center">
                            <strong><?php echo date('H:i', strtotime($start)); ?></strong><br>
                            <small class="text-muted"><?php echo date('H:i', strtotime($end)); ?></small>
                        </td>
                        <?php foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day): ?>
                        <td>
                            <?php 
                            $class = array_filter($scheduleByDay[$day], function($s) use ($start) {
                                return $s['start_time'] === $start;
                            });
                            $class = reset($class);
                            if ($class): 
                            ?>
                            <div class="timetable-cell">
                                <strong><?php echo sanitize($class['subject']); ?></strong>
                                <br><small><?php echo sanitize($class['room'] ?: '-'); ?></small>
                                <br><small class="text-muted"><?php echo sanitize($class['teacher_name'] ?: ''); ?></small>
                                <?php if ($canManageTimetable): ?>
                                <a href="?page=timetable&action=delete&id=<?php echo $class['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" 
                                   class="btn btn-sm btn-outline-danger btn-delete"
                                   onclick="return confirm('Delete this schedule?')">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canManageTimetable): ?>
<!-- Create Schedule Modal -->
<div class="modal fade" id="createModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Schedule</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="save">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Class *</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $selectedClass == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($c['name']); ?> (<?php echo $c['code']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Day of Week *</label>
                        <select name="day_of_week" class="form-select" required>
                            <option value="monday">Monday</option>
                            <option value="tuesday">Tuesday</option>
                            <option value="wednesday">Wednesday</option>
                            <option value="thursday">Thursday</option>
                            <option value="friday">Friday</option>
                            <option value="saturday">Saturday</option>
                            <option value="sunday">Sunday</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Time *</label>
                            <input type="time" name="start_time" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Time *</label>
                            <input type="time" name="end_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g., Mathematics" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Room</label>
                        <input type="text" name="room" class="form-control" placeholder="e.g., Room 101">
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.timetable-table td {
    vertical-align: middle;
    min-height: 60px;
}
.timetable-cell {
    position: relative;
    padding: 5px;
    background: #f8f9fa;
    border-radius: 4px;
    font-size: 0.85rem;
}
.timetable-cell .btn-delete {
    position: absolute;
    top: 2px;
    right: 2px;
    opacity: 0;
    transition: opacity 0.2s;
}
.timetable-cell:hover .btn-delete {
    opacity: 1;
}
</style>
<?php endif; ?>
