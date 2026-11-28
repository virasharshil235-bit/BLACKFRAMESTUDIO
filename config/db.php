<?php
/**
 * BlackFrame Studio - Master Configuration, Session & Media Helper
 * Location: C:\xampp\htdocs\blackframe_studio\config\db.php
 */

if (php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_httponly', 1);
    @ini_set('session.use_only_cookies', 1);
    @session_start();
}

// 30-minute inactivity timeout for logged-in users
if (php_sapi_name() !== 'cli' && isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['last_activity'] = time();
}

if (isset($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'admin' || ($_SESSION['user_name'] ?? '') === 'Admin Hasan')) {
    if (($_SESSION['user_name'] ?? '') === 'Admin Hasan' || empty($_SESSION['user_name']) || ($_SESSION['user_name'] ?? '') === 'Admin') {
        $_SESSION['user_name'] = 'Harshil Krishu';
    }
}

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'blackframe_studio');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Project Web Root (adjust only if folder name in htdocs changes)
if (!defined('PROJECT_WEB_ROOT')) define('PROJECT_WEB_ROOT', '/blackframe_studio');

// 1. PDO Connection (User / Client Panel)
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed (PDO): " . $e->getMessage());
}

// 2. MySQLi Connection (Admin Panel)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed (MySQLi): " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// CSRF Token Helper
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function bf_verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

// Authentication Helpers
function bf_is_client_logged_in() {
    return !empty($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'client');
}

function bf_require_client_login($redirectAfter = 'video.php') {
    if (!bf_is_client_logged_in()) {
        header("Location: login.php?redirect=" . urlencode($redirectAfter));
        exit;
    }
}

function bf_is_admin_logged_in() {
    return !empty($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'admin');
}

function bf_require_admin_login() {
    if (!bf_is_admin_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function bf_csrf_input() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Bulletproof Media & Image Path Resolver
 * Works from BOTH isro/ (Admin) and userpanel.blackframe/ (Client/Public).
 * Handles filenames ('thumb.png'), partial paths ('uploads/portfolio/thumb.png'), and external URLs.
 */
function bf_media_url($path, $type = 'general') {
    $fallbackSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='800' height='450' viewBox='0 0 800 450'%3E%3Crect width='800' height='450' fill='%23141419'/%3E%3Crect x='340' y='175' width='120' height='80' rx='12' fill='none' stroke='%23ff5500' stroke-width='4'/%3E%3Cpolygon points='388,197 388,233 420,215' fill='%23ff5500'/%3E%3Ctext x='400' y='295' fill='%239ca3af' font-family='Arial,sans-serif' font-size='18' text-anchor='middle'%3EBLACKFRAME STUDIO%3C/text%3E%3C/svg%3E";

    if (empty($path) || !is_string($path)) {
        return $fallbackSvg;
    }

    $clean = trim($path);
    if (filter_var($clean, FILTER_VALIDATE_URL)) {
        return htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
    }

    $projectDiskRoot = dirname(__DIR__); // C:\xampp\htdocs\blackframe_studio
    $filename = basename(str_replace('\\', '/', $clean));
    $stripped = ltrim(str_replace(['../', './', '\\'], ['', '', '/'], $clean), '/');

    // Candidate locations relative to project root
    $candidates = [
        $stripped,
        'isro/' . $stripped,
        'isro/uploads/' . $filename,
        'isro/uploads/portfolio/' . $filename,
        'isro/uploads/services/' . $filename,
        'isro/uploads/team/' . $filename,
        'isro/assets/images/team/' . $filename,
        'isro/assets/images/avatar/' . $filename,
        'userpanel.blackframe/' . $stripped,
        'userpanel.blackframe/uploads/' . $filename,
        'userpanel.blackframe/uploads/portfolio/' . $filename,
        'userpanel.blackframe/uploads/team/' . $filename,
        'userpanel.blackframe/assets/images/' . $filename,
    ];

    foreach ($candidates as $rel) {
        $fullDisk = $projectDiskRoot . '/' . $rel;
        if (is_file($fullDisk)) {
            return htmlspecialchars(PROJECT_WEB_ROOT . '/' . $rel, ENT_QUOTES, 'UTF-8');
        }
    }

    return $fallbackSvg;
}
?>
