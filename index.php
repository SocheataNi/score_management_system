<?php
require_once 'config/config.php';

// Start output buffering to allow CSV export headers
ob_start();

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'list';

if (!isLoggedIn() && $page !== 'login') {
    redirect('login.php');
}

if ($page === 'logout') {
    $user = new User();
    $user->logout();
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { 
            --primary: #4f46e5; 
            --success: #10b981; 
            --warning: #f59e0b; 
            --danger: #ef4444;
            --bg-body: #f3f4f6;
            --bg-card: #ffffff;
            --bg-sidebar: linear-gradient(180deg, #1e1b4b 0%, #312e81 100%);
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --topbar-bg: #ffffff;
        }
        [data-theme="dark"] {
            --bg-body: #1f2937;
            --bg-card: #374151;
            --bg-sidebar: linear-gradient(180deg, #0f172a 0%, #1e3a8a 100%);
            --text-primary: #f9fafb;
            --text-secondary: #9ca3af;
            --border-color: #4b5563;
            --topbar-bg: #374151;
        }
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: var(--bg-body); 
            color: var(--text-primary);
            transition: background 0.3s, color 0.3s;
        }
        .card { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            background: var(--bg-card);
            color: var(--text-primary);
            transition: background 0.3s, color 0.3s;
        }
        .card-header { background: transparent; border-bottom: 1px solid var(--border-color); }
        .sidebar { min-height: 100vh; background: var(--bg-sidebar); }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 8px; margin: 4px 0; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: #fff; }
        .score-badge { display: inline-flex; align-items: center; justify-content: center; width: 50px; height: 50px; border-radius: 50%; font-weight: bold; font-size: 16px; }
        .score-green { background: #d1fae5; color: #065f46; }
        .score-amber { background: #fef3c7; color: #92400e; }
        .score-red { background: #fee2e2; color: #991b1b; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-active { background: #dbeafe; color: #1e40af; }
        .status-planning { background: #fef3c7; color: #92400e; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .priority-badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .priority-critical { background: #fee2e2; color: #dc2626; }
        .priority-high { background: #ffedd5; color: #ea580c; }
        .priority-medium { background: #dbeafe; color: #2563eb; }
        .priority-low { background: #f3f4f6; color: #6b7280; }
        .role-badge-admin { background: #dc2626; }
        .role-badge-pm_owner { background: #7c3aed; }
        .role-badge-teacher { background: #059669; }
        .role-badge-student { background: #2563eb; }
        .role-badge-team_member { background: #6b7280; }
        .role-badge-leadership { background: #ea580c; }
        .role-badge-auditor { background: #0891b2; }
        .topbar { background: var(--topbar-bg) !important; border-color: var(--border-color) !important; transition: background 0.3s, border-color 0.3s; }
        .form-control { background: var(--bg-card); color: var(--text-primary); border-color: var(--border-color); }
        .form-control:disabled { background: var(--bg-body); }
        .form-label { color: var(--text-primary); }
        .dropdown-menu { background: var(--bg-card); border-color: var(--border-color); }
        .dropdown-item { color: var(--text-primary); }
        .dropdown-item:hover { background: var(--bg-body); }
        .table { color: var(--text-primary); }
        .alert-success { background: #d1fae5; color: #065f46; border: none; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: none; }
        .alert-warning { background: #fef3c7; color: #92400e; border: none; }
        .theme-toggle { 
            cursor: pointer; 
            padding: 8px 14px; 
            border-radius: 50%;
            transition: all 0.3s;
            background: #4f46e5;
            color: #fff !important;
            border: none;
            font-size: 16px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .theme-toggle:hover { 
            background: #4338ca;
            transform: rotate(15deg);
        }
    </style>
</head>
<body>
<?php if (isLoggedIn()): ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-0">
            <div class="p-3 text-center border-bottom border-secondary">
                <h5 class="text-white mb-0"><i class="fas fa-chart-line me-2"></i>Score System</h5>
            </div>
            <nav class="nav flex-column p-2">
                <a href="?page=dashboard" class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-home me-2"></i> Dashboard</a>
                <a href="?page=projects" class="nav-link <?php echo $page === 'projects' ? 'active' : ''; ?>"><i class="fas fa-folder me-2"></i> Projects</a>
                <?php if (isPMOwner()): ?>
                <a href="?page=scorecards" class="nav-link <?php echo $page === 'scorecards' ? 'active' : ''; ?>"><i class="fas fa-clipboard-list me-2"></i> Scorecards</a>
                <?php endif; ?>
                <a href="?page=risks" class="nav-link <?php echo $page === 'risks' ? 'active' : ''; ?>"><i class="fas fa-exclamation-triangle me-2"></i> Risks</a>
                <a href="?page=classes" class="nav-link <?php echo $page === 'classes' ? 'active' : ''; ?>"><i class="fas fa-chalkboard me-2"></i> Classes</a>
                <a href="?page=students" class="nav-link <?php echo $page === 'students' ? 'active' : ''; ?>"><i class="fas fa-user-graduate me-2"></i> Students</a>
                <a href="?page=reports" class="nav-link <?php echo $page === 'reports' ? 'active' : ''; ?>"><i class="fas fa-chart-bar me-2"></i> Reports</a>
                <?php if (isAdmin()): ?>
                <a href="?page=admin" class="nav-link <?php echo $page === 'admin' ? 'active' : ''; ?>"><i class="fas fa-cog me-2"></i> Admin</a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="col-md-10">
            <div class="topbar px-4 py-3 bg-white d-flex justify-content-between align-items-center border-bottom">
                <h4 class="mb-0 text-capitalize"><?php echo str_replace('_', ' ', $page); ?></h4>
                <div class="d-flex align-items-center gap-3">
                    <!-- Notifications -->
                    <?php
                    $unreadCount = 0;
                    $recentNotifications = [];
                    if (class_exists('Notification')) {
                        try {
                            $notification = new Notification();
                            $unreadCount = $notification->getUnreadCount($_SESSION['user_id']);
                            $recentNotifications = $notification->getByUser($_SESSION['user_id'], 5);
                        } catch (Exception $e) {
                            // Table doesn't exist yet - ignore
                            $unreadCount = 0;
                            $recentNotifications = [];
                        }
                    }
                    ?>
                    <div class="dropdown">
                        <button class="btn position-relative" data-bs-toggle="dropdown">
                            <i class="fas fa-bell fa-lg"></i>
                            <?php if (!empty($unreadCount) && $unreadCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unreadCount; ?>
                            </span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end" style="width: 320px; max-height: 400px; overflow-y: auto;">
                            <div class="p-2 border-bottom">
                                <strong>Notifications</strong>
                                <?php if (!empty($unreadCount) && $unreadCount > 0): ?>
                                <a href="?page=notifications&mark_read=1" class="float-end small">Mark all read</a>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($recentNotifications)): ?>
                                <?php foreach ($recentNotifications as $n): ?>
                                <a class="dropdown-item <?php echo $n['is_read'] ? '' : 'bg-light'; ?>" href="<?php echo $n['link'] ?? '#'; ?>">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-circle text-<?php echo $n['type'] ?? 'primary'; ?> me-2 mt-1" style="font-size: 8px;"></i>
                                        <div>
                                            <div class="small fw-bold"><?php echo sanitize($n['title']); ?></div>
                                            <div class="small text-muted text-truncate" style="max-width: 220px;"><?php echo sanitize($n['message']); ?></div>
                                            <div class="small text-muted"><?php echo formatDate($n['created_at']); ?></div>
                                        </div>
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <div class="p-3 text-center text-muted">No notifications</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <button class="btn theme-toggle" id="themeToggle" title="Toggle dark/light mode">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </button>
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i> <?php echo $_SESSION['full_name']; ?>
                            <span class="badge bg-<?php 
                                $roleColors = ['admin' => 'danger', 'pm_owner' => 'purple', 'teacher' => 'success', 'student' => 'primary', 'team_member' => 'secondary', 'leadership' => 'warning', 'auditor' => 'info'];
                                echo $roleColors[$_SESSION['role']] ?? 'secondary';
                            ?> ms-1"><?php echo ucfirst($_SESSION['role']); ?></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="?page=profile">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="?page=logout">Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="p-4">
<?php endif; ?>
<?php
$pageFile = 'pages/' . $page . '.php';
if (file_exists($pageFile)) { include $pageFile; }
else { echo '<div class="alert alert-danger">Page not found</div>'; }
?>
<?php if (isLoggedIn()): ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Theme toggle functionality
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    
    // Check for saved theme preference or default to light
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        themeIcon.classList.remove('fa-moon');
        themeIcon.classList.add('fa-sun');
    }
    
    // Toggle theme on button click
    themeToggle.addEventListener('click', function() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        if (newTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
            localStorage.setItem('theme', 'dark');
            themeIcon.classList.remove('fa-moon');
            themeIcon.classList.add('fa-sun');
        } else {
            document.documentElement.removeAttribute('data-theme');
            localStorage.setItem('theme', 'light');
            themeIcon.classList.remove('fa-sun');
            themeIcon.classList.add('fa-moon');
        }
    });
</script>
</body>
</html>
<?php
// Flush output buffer at the end
ob_end_flush();
?>
