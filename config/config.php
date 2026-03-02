<?php
/**
 * Configuration File
 * Project Scoring System
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session start
session_start();

// Base URL
define('BASE_URL', 'http://localhost/Score_system/');

// Database configuration - UPDATE THESE TO MATCH YOUR MYSQL
define('DB_HOST', 'localhost');
define('DB_NAME', 'score_system');
define('DB_USER', 'root');
define('DB_PASS', '123456'); // CHANGE THIS TO YOUR MYSQL PASSWORD

// Application settings
define('APP_NAME', 'Project Scoring System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // development, production

// Timezone
date_default_timezone_set('Asia/Phnom_Penh');

// Default score thresholds
define('SCORE_GREEN', 85);
define('SCORE_AMBER', 70);
define('SCORE_RED', 70);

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

// CSRF Token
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
