<?php
/**
 * Configuration File
 * Project Scoring System
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL
define('BASE_URL', getenv('BASE_URL') ?: 'http://127.0.0.1/Score_system/');

// Database configuration - UPDATE THESE TO MATCH YOUR MYSQL
// IMPORTANT: For production, use environment variables instead of hardcoding
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'score_system');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '123456');

// Verify database credentials are set for production
if (getenv('APP_ENV') === 'production' && (empty(getenv('DB_PASSWORD')) || getenv('DB_PASSWORD') === '')) {
    die('ERROR: Database password must be set via DB_PASSWORD environment variable in production.');
}

// Development fallback - warn about using default credentials
if (DB_PASS === '') {
    error_log('WARNING: Using empty database password. Set DB_PASSWORD environment variable for production.');
}

// Application settings
define('APP_NAME', 'Project Scoring System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'development'); // development, production

// Timezone
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Bangkok');

// Default score thresholds
define('SCORE_GREEN', 85);
define('SCORE_AMBER', 70);
define('SCORE_RED', 50);

// Pagination
define('ITEMS_PER_PAGE', 20);

// Status colors for RAG
function getRagStatus($score) {
    if ($score >= SCORE_GREEN) return 'green';
    if ($score >= SCORE_AMBER) return 'amber';
    return 'red';
}

function getRagColor($status) {
    switch($status) {
        case 'green': return '#28a745';
        case 'amber': return '#ffc107';
        case 'red': return '#dc3545';
        default: return '#6c757d';
    }
}

// Auto-load classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Helper functions
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isPMOwner() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'pm_owner']);
}

function isLeadership() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'pm_owner', 'leadership']);
}

function sanitize($input) {
    if ($input === null || $input === false) {
        return '';
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    if (empty($date)) return '-';
    return date('M d, Y', strtotime($date));
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// CSRF Token functions
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// JSON response
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Alert/Message functions
function setAlert($message, $type = 'success') {
    $_SESSION['alert'] = ['message' => $message, 'type' => $type];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

// Time ago function for notifications
function timeAgo($datetime) {
    if (empty($datetime)) return '';
    
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}
