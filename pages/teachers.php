<?php
require_once __DIR__ . '/../classes/User.php';

$currentRole = $_SESSION['role'] ?? '';
$canViewTeachers = in_array($currentRole, ['admin', 'teacher']);
$canManageTeachers = $currentRole === 'admin';

if (!$canViewTeachers) {
    echo '<div class="alert alert-danger">Access denied</div>';
    return;
}

$user = new User();
$orgId = $_SESSION['organization_id'] ?? 1;
$currentUserId = $_SESSION['user_id'] ?? null;
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$search = trim($_GET['search'] ?? '');
$pageAlert = null;
$showCreateModal = false;
$createForm = [
    'username' => '',
    'full_name' => '',
    'email' => '',
    'department' => ''
];
$teacherData = null;
$teacherBaseUrl = '?page=teachers' . ($search !== '' ? '&search=' . urlencode($search) : '');

$validateTeacherData = function (array $source) {
    $username = strtolower(trim($source['username'] ?? ''));
    $fullName = trim($source['full_name'] ?? '');
    $email = strtolower(trim($source['email'] ?? ''));
    $department = trim($source['department'] ?? '');
    $password = (string) ($source['password'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        return [null, 'Username must be 3-50 letters, numbers, or underscores.'];
    }

    if ($fullName === '') {
        return [null, 'Full name is required.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [null, 'Please enter a valid email address.'];
    }

    if ($password !== '' && strlen($password) < 6) {
        return [null, 'Password must be at least 6 characters.'];
    }

    return [[
        'username' => $username,
        'full_name' => $fullName,
        'email' => $email,
        'department' => $department,
        'password' => $password
    ], null];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $pageAlert = ['type' => 'danger', 'message' => 'Invalid token'];
    } elseif (!$canManageTeachers) {
        $pageAlert = ['type' => 'danger', 'message' => 'Access denied'];
        $action = 'list';
    } elseif ($action === 'save') {
        [$formData, $validationError] = $validateTeacherData($_POST);
        $createForm = [
            'username' => trim($_POST['username'] ?? ''),
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'department' => trim($_POST['department'] ?? '')
        ];
        $showCreateModal = true;

        if ($validationError !== null) {
            $pageAlert = ['type' => 'danger', 'message' => $validationError];
        } elseif ($user->usernameExists($formData['username'])) {
            $pageAlert = ['type' => 'danger', 'message' => 'Username already exists.'];
        } elseif ($user->emailExists($formData['email'])) {
            $pageAlert = ['type' => 'danger', 'message' => 'Email already exists.'];
        } else {
            try {
                $generatedPassword = $formData['password'] === '' ? $formData['username'] . '123' : null;
                $user->create([
                    'username' => $formData['username'],
                    'email' => $formData['email'],
                    'full_name' => $formData['full_name'],
                    'role' => 'teacher',
                    'department' => $formData['department'],
                    'organization_id' => $orgId,
                    'is_active' => 1,
                    'password' => $generatedPassword ?? $formData['password']
                ]);

                $pageAlert = [
                    'type' => 'success',
                    'message' => $generatedPassword
                        ? 'Teacher created successfully. Default login password: ' . sanitize($generatedPassword)
                        : 'Teacher created successfully.'
                ];
                $showCreateModal = false;
                $createForm = ['username' => '', 'full_name' => '', 'email' => '', 'department' => ''];
                $action = 'list';
            } catch (Exception $e) {
                $pageAlert = ['type' => 'danger', 'message' => sanitize($e->getMessage())];
            }
        }
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $teacherId = intval($_POST['id']);
        $existingTeacher = $user->getTeacherById($teacherId, $orgId);

        if (!$existingTeacher) {
            $pageAlert = ['type' => 'danger', 'message' => 'Teacher not found.'];
            $action = 'list';
        } else {
            [$formData, $validationError] = $validateTeacherData($_POST);
            $teacherData = [
                'id' => $teacherId,
                'username' => trim($_POST['username'] ?? ''),
                'full_name' => trim($_POST['full_name'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'department' => trim($_POST['department'] ?? ''),
                'class_count' => $existingTeacher['class_count'] ?? 0,
                'subject_count' => $existingTeacher['subject_count'] ?? 0
            ];
            $action = 'edit';

            if ($validationError !== null) {
                $pageAlert = ['type' => 'danger', 'message' => $validationError];
            } elseif ($user->usernameExists($formData['username'], $teacherId)) {
                $pageAlert = ['type' => 'danger', 'message' => 'Username already exists.'];
            } elseif ($user->emailExists($formData['email'], $teacherId)) {
                $pageAlert = ['type' => 'danger', 'message' => 'Email already exists.'];
            } else {
                try {
                    $updateData = [
                        'username' => $formData['username'],
                        'email' => $formData['email'],
                        'full_name' => $formData['full_name'],
                        'department' => $formData['department'],
                        'role' => 'teacher',
                        'organization_id' => $orgId
                    ];

                    if ($formData['password'] !== '') {
                        $updateData['password'] = $formData['password'];
                    }

                    $user->update($teacherId, $updateData);
                    $pageAlert = ['type' => 'success', 'message' => 'Teacher updated successfully.'];
                    $teacherData = null;
                    $action = 'list';
                } catch (Exception $e) {
                    $pageAlert = ['type' => 'danger', 'message' => sanitize($e->getMessage())];
                }
            }
        }
    }
}

if ($action === 'reset_password' && isset($_GET['id'])) {
    if (!$canManageTeachers) {
        $pageAlert = ['type' => 'danger', 'message' => 'Access denied'];
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        $pageAlert = ['type' => 'danger', 'message' => 'Invalid token'];
    } else {
        $teacher = $user->getTeacherById(intval($_GET['id']), $orgId);

        if (!$teacher) {
            $pageAlert = ['type' => 'danger', 'message' => 'Teacher not found.'];
        } else {
            $defaultPassword = $teacher['username'] . '123';
            $user->update((int) $teacher['id'], ['password' => $defaultPassword]);
            $pageAlert = [
                'type' => 'success',
                'message' => 'Password reset successfully. New password: ' . sanitize($defaultPassword)
            ];
        }
    }

    $action = 'list';
}

if ($action === 'delete' && isset($_GET['id'])) {
    if (!$canManageTeachers) {
        $pageAlert = ['type' => 'danger', 'message' => 'Access denied'];
    } elseif (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        $pageAlert = ['type' => 'danger', 'message' => 'Invalid token'];
    } else {
        $teacher = $user->getTeacherById(intval($_GET['id']), $orgId);

        if (!$teacher) {
            $pageAlert = ['type' => 'danger', 'message' => 'Teacher not found.'];
        } elseif ((int) $teacher['id'] === (int) $currentUserId) {
            $pageAlert = ['type' => 'warning', 'message' => 'You cannot deactivate the account you are using.'];
        } else {
            $user->deactivate((int) $teacher['id']);
            $pageAlert = ['type' => 'success', 'message' => 'Teacher deactivated successfully.'];
        }
    }

    $action = 'list';
}

if ($action === 'edit' && isset($_GET['id']) && $teacherData === null) {
    if (!$canManageTeachers) {
        $pageAlert = ['type' => 'danger', 'message' => 'Access denied'];
        $action = 'list';
    } else {
        $teacherData = $user->getTeacherById(intval($_GET['id']), $orgId);

        if (!$teacherData) {
            $pageAlert = ['type' => 'danger', 'message' => 'Teacher not found.'];
            $action = 'list';
        }
    }
}

$teachers = $user->getTeachers($orgId, $search);
$teacherCount = count($teachers);
$classAssignments = 0;
$subjectAssignments = 0;

foreach ($teachers as $teacher) {
    $classAssignments += (int) ($teacher['class_count'] ?? 0);
    $subjectAssignments += (int) ($teacher['subject_count'] ?? 0);
}
?>

<?php if ($pageAlert): ?>
<div class="alert alert-<?php echo sanitize($pageAlert['type']); ?>">
    <?php echo sanitize($pageAlert['message']); ?>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1"><i class="fas fa-chalkboard-teacher me-2"></i>Teachers</h4>
        <p class="text-muted mb-0">
            <?php echo $canManageTeachers ? 'Create and manage teacher login accounts.' : 'Browse the teachers in your organization.'; ?>
        </p>
    </div>
    <?php if ($canManageTeachers): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTeacherModal">
        <i class="fas fa-plus me-1"></i> Add Teacher
    </button>
    <?php endif; ?>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #2563eb;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Active Teachers</p>
                <h3 class="mb-0"><?php echo $teacherCount; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #10b981;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Assigned Classes</p>
                <h3 class="mb-0"><?php echo $classAssignments; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #f59e0b;">
            <div class="card-body">
                <p class="text-muted mb-1 small">Assigned Subjects</p>
                <h3 class="mb-0"><?php echo $subjectAssignments; ?></h3>
            </div>
        </div>
    </div>
</div>

<form method="GET" class="mb-4">
    <input type="hidden" name="page" value="teachers">
    <div class="input-group" style="max-width: 420px;">
        <input type="text" name="search" class="form-control" placeholder="Search by name, username, email, or department..." value="<?php echo sanitize($search); ?>">
        <button type="submit" class="btn btn-outline-secondary">
            <i class="fas fa-search"></i>
        </button>
        <?php if ($search !== ''): ?>
        <a href="?page=teachers" class="btn btn-outline-danger">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($teachers)): ?>
<div class="alert alert-info">
    No teachers found.<?php echo $search !== '' ? ' Try a different search term.' : ($canManageTeachers ? ' Add your first teacher account.' : ''); ?>
</div>
<?php else: ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Teacher</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Classes</th>
                    <th>Subjects</th>
                    <th>Joined</th>
                    <?php if ($canManageTeachers): ?>
                    <th class="text-end">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $teacher): ?>
                <tr<?php echo (int) $teacher['id'] === (int) $currentUserId ? ' class="table-primary"' : ''; ?>>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="<?php echo !empty($teacher['avatar']) ? 'uploads/' . sanitize($teacher['avatar']) : 'assets/default-avatar.svg'; ?>" class="rounded-circle me-2" style="width: 36px; height: 36px; object-fit: cover;">
                            <div>
                                <strong><?php echo sanitize($teacher['full_name']); ?></strong>
                                <?php if ((int) $teacher['id'] === (int) $currentUserId): ?>
                                <br><small class="text-primary">Your account</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-secondary"><?php echo sanitize($teacher['username']); ?></span></td>
                    <td><?php echo sanitize($teacher['email']); ?></td>
                    <td><?php echo sanitize($teacher['department'] ?: '-'); ?></td>
                    <td><span class="badge bg-info"><?php echo (int) $teacher['class_count']; ?></span></td>
                    <td><span class="badge bg-success"><?php echo (int) $teacher['subject_count']; ?></span></td>
                    <td><?php echo formatDate($teacher['created_at']); ?></td>
                    <?php if ($canManageTeachers): ?>
                    <td class="text-end">
                        <a href="<?php echo $teacherBaseUrl; ?>&action=edit&id=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit teacher">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="<?php echo $teacherBaseUrl; ?>&action=reset_password&id=<?php echo $teacher['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" class="btn btn-sm btn-outline-warning" title="Reset password" onclick="return confirm('Reset this teacher password to the default value?')">
                            <i class="fas fa-key"></i>
                        </a>
                        <a href="<?php echo $teacherBaseUrl; ?>&action=delete&id=<?php echo $teacher['id']; ?>&csrf_token=<?php echo urlencode(generateCSRFToken()); ?>" class="btn btn-sm btn-outline-danger" title="Deactivate teacher" onclick="return confirm('Deactivate this teacher account?')">
                            <i class="fas fa-user-slash"></i>
                        </a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($canManageTeachers): ?>
<div class="modal fade<?php echo $showCreateModal ? ' show' : ''; ?>" id="createTeacherModal" tabindex="-1"<?php echo $showCreateModal ? ' style="display: block; background: rgba(0,0,0,0.5);"' : ''; ?> aria-hidden="<?php echo $showCreateModal ? 'false' : 'true'; ?>">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Teacher</h5>
                <a href="<?php echo $teacherBaseUrl; ?>" class="btn-close"></a>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="save">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" value="<?php echo sanitize($createForm['username']); ?>" placeholder="e.g., sokha_teacher" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo sanitize($createForm['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo sanitize($createForm['email']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department / Subject</label>
                        <input type="text" name="department" class="form-control" value="<?php echo sanitize($createForm['department']); ?>" placeholder="e.g., Mathematics">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Leave blank for default ([username]123)">
                        <small class="text-muted">Default password: [username]123</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="<?php echo $teacherBaseUrl; ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canManageTeachers && $action === 'edit' && $teacherData): ?>
<div class="modal fade show" id="editTeacherModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Teacher</h5>
                <a href="<?php echo $teacherBaseUrl; ?>" class="btn-close"></a>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo (int) $teacherData['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" value="<?php echo sanitize($teacherData['username']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo sanitize($teacherData['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo sanitize($teacherData['email']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department / Subject</label>
                        <input type="text" name="department" class="form-control" value="<?php echo sanitize($teacherData['department']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Assigned Classes</label>
                            <input type="text" class="form-control" value="<?php echo (int) ($teacherData['class_count'] ?? 0); ?>" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Assigned Subjects</label>
                            <input type="text" class="form-control" value="<?php echo (int) ($teacherData['subject_count'] ?? 0); ?>" disabled>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="<?php echo $teacherBaseUrl; ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
