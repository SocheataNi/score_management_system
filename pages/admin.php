<?php
if (!isAdmin()) { echo '<div class="alert alert-danger">Access denied</div>'; return; }

$user = new User();
$orgId = $_SESSION['organization_id'] ?? 1;
$users = $user->getAll($orgId);

// Get settings
$db = Database::getInstance();
$settings = $db->fetchAll("SELECT * FROM settings WHERE organization_id = ?", [$orgId]);
$settingsMap = [];
foreach ($settings as $s) {
    $settingsMap[$s['setting_key']] = $s['setting_value'];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif (isset($_POST['save_user'])) {
        $data = [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'full_name' => $_POST['full_name'],
            'role' => $_POST['role'],
            'department' => $_POST['department'],
            'organization_id' => $orgId
        ];
        if (!empty($_POST['password'])) $data['password'] = $_POST['password'];
        $user->create($data);
        echo '<div class="alert alert-success">User created!</div>';
        $users = $user->getAll($orgId);
    } elseif (isset($_POST['save_settings'])) {
        // Save academic year settings
        $settingsToSave = [
            'academic_year' => $_POST['academic_year'],
            'semester' => $_POST['semester'],
            'grading_scale_a' => $_POST['grading_scale_a'],
            'grading_scale_b' => $_POST['grading_scale_b'],
            'grading_scale_c' => $_POST['grading_scale_c'],
            'grading_scale_d' => $_POST['grading_scale_d'],
            'score_green_threshold' => $_POST['score_green_threshold'],
            'score_amber_threshold' => $_POST['score_amber_threshold'],
            'risk_score_threshold' => $_POST['risk_score_threshold'],
            'attendance_required' => $_POST['attendance_required']
        ];
        
        foreach ($settingsToSave as $key => $value) {
            $existing = $db->fetchRow("SELECT id FROM settings WHERE organization_id = ? AND setting_key = ?", [$orgId, $key]);
            if ($existing) {
                $db->update('settings', ['setting_value' => $value], 'id = ?', [$existing['id']]);
            } else {
                $db->insert('settings', ['organization_id' => $orgId, 'setting_key' => $key, 'setting_value' => $value, 'updated_by' => $_SESSION['user_id']]);
            }
        }
        echo '<div class="alert alert-success">Settings saved!</div>';
        $settings = $db->fetchAll("SELECT * FROM settings WHERE organization_id = ?", [$orgId]);
        $settingsMap = [];
        foreach ($settings as $s) {
            $settingsMap[$s['setting_key']] = $s['setting_value'];
        }
    }
}

$activeTab = $_GET['tab'] ?? 'users';
?>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?php echo $activeTab === 'users' ? 'active' : ''; ?>" href="?page=admin&tab=users">User Management</a></li>
    <li class="nav-item"><a class="nav-link <?php echo $activeTab === 'settings' ? 'active' : ''; ?>" href="?page=admin&tab=settings">Academic & Grading</a></li>
</ul>

<?php if ($activeTab === 'users'): ?>
<div class="d-flex justify-content-end mb-4">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"><i class="fas fa-plus me-1"></i> New User</button>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>User</th><th>Email</th><th>Role</th><th>Department</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><img src="<?php echo !empty($u['avatar']) ? 'uploads/' . sanitize($u['avatar']) : 'assets/default-avatar.svg'; ?>" class="rounded-circle me-2" style="width: 32px; height: 32px; object-fit: cover;"><strong><?php echo sanitize($u['full_name']); ?></strong><br><small class="text-muted"><?php echo sanitize($u['username']); ?></small></td>
                    <td><?php echo sanitize($u['email']); ?></td>
                    <td><span class="badge bg-<?php echo $u['role'] === 'admin' ? 'danger' : 'primary'; ?>"><?php echo ucfirst(str_replace('_', ' ', $u['role'])); ?></span></td>
                    <td><?php echo sanitize($u['department'] ?: '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; // end users tab ?>

<?php if ($activeTab === 'settings'): ?>
<div class="card">
    <div class="card-header"><h5 class="mb-0">Academic Year & Grading Settings</h5></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="save_settings" value="1">
            
            <h6 class="text-muted mb-3">Academic Calendar</h6>
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">Academic Year</label>
                    <input type="text" name="academic_year" class="form-control" value="<?php echo $settingsMap['academic_year'] ?? date('Y'); ?>" placeholder="e.g., 2025-2026">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Current Semester</label>
                    <select name="semester" class="form-select">
                        <option value="1" <?php echo ($settingsMap['semester'] ?? '1') === '1' ? 'selected' : ''; ?>>Semester 1</option>
                        <option value="2" <?php echo ($settingsMap['semester'] ?? '1') === '2' ? 'selected' : ''; ?>>Semester 2</option>
                        <option value="summer" <?php echo ($settingsMap['semester'] ?? '') === 'summer' ? 'selected' : ''; ?>>Summer</option>
                    </select>
                </div>
            </div>
            
            <h6 class="text-muted mb-3">Grading Scale (Minimum Scores)</h6>
            <div class="row mb-4">
                <div class="col-md-3">
                    <label class="form-label">Grade A (Excellent)</label>
                    <div class="input-group">
                        <input type="number" name="grading_scale_a" class="form-control" value="<?php echo $settingsMap['grading_scale_a'] ?? 90; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Grade B (Good)</label>
                    <div class="input-group">
                        <input type="number" name="grading_scale_b" class="form-control" value="<?php echo $settingsMap['grading_scale_b'] ?? 80; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Grade C (Satisfactory)</label>
                    <div class="input-group">
                        <input type="number" name="grading_scale_c" class="form-control" value="<?php echo $settingsMap['grading_scale_c'] ?? 70; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Grade D (Pass)</label>
                    <div class="input-group">
                        <input type="number" name="grading_scale_d" class="form-control" value="<?php echo $settingsMap['grading_scale_d'] ?? 60; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
            </div>
            
            <h6 class="text-muted mb-3">Risk & Performance Thresholds</h6>
            <div class="row mb-4">
                <div class="col-md-4">
                    <label class="form-label">Green Score Threshold</label>
                    <div class="input-group">
                        <input type="number" name="score_green_threshold" class="form-control" value="<?php echo $settingsMap['score_green_threshold'] ?? 85; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                    <small class="text-muted">Scores above this are considered good</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Amber Score Threshold</label>
                    <div class="input-group">
                        <input type="number" name="score_amber_threshold" class="form-control" value="<?php echo $settingsMap['score_amber_threshold'] ?? 70; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                    <small class="text-muted">Scores above this are warning</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Risk Alert Threshold</label>
                    <div class="input-group">
                        <input type="number" name="risk_score_threshold" class="form-control" value="<?php echo $settingsMap['risk_score_threshold'] ?? 50; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                    <small class="text-muted">Scores below this trigger alerts</small>
                </div>
            </div>
            
            <h6 class="text-muted mb-3">Attendance Settings</h6>
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">Required Attendance</label>
                    <div class="input-group">
                        <input type="number" name="attendance_required" class="form-control" value="<?php echo $settingsMap['attendance_required'] ?? 80; ?>" min="0" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                    <small class="text-muted">Minimum attendance required to pass</small>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Settings</button>
        </form>
    </div>
</div>

<?php endif; // end settings tab ?>

<div class="modal fade" id="userModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">New User</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="save_user" value="1">
                    <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
                    <div class="row">
                        <div class="col mb-3"><label class="form-label">Role</label><select name="role" class="form-select"><option value="team_member">Team Member</option><option value="teacher">Teacher</option><option value="pm_owner">PM Owner</option><option value="leadership">Leadership</option><option value="parent">Parent</option><option value="admin">Admin</option></select></div>
                        <div class="col mb-3"><label class="form-label">Department</label><input type="text" name="department" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create</button></div>
            </form>
        </div>
    </div>
</div>
