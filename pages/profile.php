<?php
$user = new User();
$studentModel = new Student();
$isStudent = (($_SESSION['role'] ?? '') === 'student');
$currentUser = $user->getCurrentUser();

// Handle case where user is not found
if (!$currentUser) {
    echo '<div class="alert alert-danger">User not found. Please login again.</div>';
    echo '<a href="login.php" class="btn btn-primary">Login</a>';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo '<div class="alert alert-danger">Invalid token</div>';
    } elseif (isset($_POST['update_profile'])) {
        $fullName = trim($_POST['full_name']);
        if ($isStudent) {
            $nameParts = preg_split('/\s+/', $fullName, 2);
            $studentModel->update($_SESSION['student_id'] ?? $_SESSION['user_id'], [
                'first_name' => $nameParts[0] ?? $fullName,
                'last_name' => $nameParts[1] ?? '',
                'email' => $_POST['email'],
                'phone' => $_POST['phone'] ?? ''
            ]);
        } else {
            $user->update($_SESSION['user_id'], [
                'full_name' => $fullName,
                'email' => $_POST['email'],
                'department' => $_POST['department']
            ]);
        }
        
        $_SESSION['full_name'] = $fullName;
        echo '<div class="alert alert-success">Profile updated!</div>';
        $currentUser = $user->getCurrentUser();
    } elseif (isset($_POST['change_password'])) {
        if (($_POST['new_password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
            echo '<div class="alert alert-danger">New password and confirmation do not match.</div>';
        } elseif ($user->changePassword($_SESSION['user_id'], $_POST['old_password'], $_POST['new_password'])) {
            echo '<div class="alert alert-success">Password changed!</div>';
        } else {
            echo '<div class="alert alert-danger">Current password incorrect!</div>';
        }
    } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $result = $user->uploadAvatar($_SESSION['user_id'], $_FILES['avatar']);
        if ($result) {
            echo '<div class="alert alert-success">Avatar updated!</div>';
            $currentUser = $user->getCurrentUser();
        } else {
            echo '<div class="alert alert-danger">Failed to upload avatar. Allowed: JPG, PNG, GIF, WebP. Check uploads folder permissions.</div>';
        }
    } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadErrors = [UPLOAD_ERR_INI_SIZE => 'File too large (php.ini limit)', UPLOAD_ERR_FORM_SIZE => 'File too large (form limit)', UPLOAD_ERR_PARTIAL => 'File partially uploaded', UPLOAD_ERR_NO_TMP_DIR => 'Temp folder missing', UPLOAD_ERR_CANT_WRITE => 'Cannot write file', UPLOAD_ERR_EXTENSION => 'File type not allowed'];
        echo '<div class="alert alert-danger">Upload error: ' . ($uploadErrors[$_FILES['avatar']['error']] ?? 'Unknown error') . '</div>';
    }
}
$avatarPath = !empty($currentUser['avatar']) ? 'uploads/' . $currentUser['avatar'] : 'assets/default-avatar.svg';
?>
<div class="row">
    <div class="col-md-4 text-center mb-4">
        <div class="card">
            <div class="card-body">
                <img src="<?php echo $avatarPath; ?>" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;" alt="Avatar">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="mb-2">
                        <input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Upload Photo</button>
                    <p class="text-muted small mt-2 mb-0">Allowed: JPG, PNG, GIF, WebP</p>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Profile</h5></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="mb-3"><label class="form-label">Username</label><input type="text" class="form-control" value="<?php echo sanitize($currentUser['username'] ?? ''); ?>" disabled></div>
                    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" value="<?php echo sanitize($currentUser['full_name'] ?? ''); ?>" required></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo sanitize($currentUser['email'] ?? ''); ?>" required></div>
                    <?php if ($isStudent): ?>
                    <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?php echo sanitize($currentUser['phone'] ?? ''); ?>"></div>
                    <?php else: ?>
                    <div class="mb-3"><label class="form-label">Department</label><input type="text" name="department" class="form-control" value="<?php echo sanitize($currentUser['department'] ?? ''); ?>"></div>
                    <?php endif; ?>
                    <div class="mb-3"><label class="form-label">Role</label><input type="text" class="form-control" value="<?php echo ucfirst(str_replace('_', ' ', $currentUser['role'] ?? '')); ?>" disabled></div>
                    <button class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Change Password</h5></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="change_password" value="1">
                    <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="old_password" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                    <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    <button class="btn btn-warning">Change</button>
                </form>
            </div>
        </div>
    </div>
</div>
