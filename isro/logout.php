<?php
// =========================================================================
// BLACKFRAME STUDIO - DIRECT SILENT LOGOUT
// =========================================================================
require_once __DIR__ . '/../config/db.php';

// 1. Clear session array
$_SESSION = array();

// 2. Erase session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 3. Destroy session
session_destroy();

// 4. Prevent browser back-button caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 5. Redirect straight to login page with status flag
header("Location: login.php?status=logged_out");
exit;
?>