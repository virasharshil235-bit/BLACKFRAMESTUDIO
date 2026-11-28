<?php
/**
 * BLACKFRAME STUDIO SESSION DESTRUCTOR
 * Clears and terminates the administrator runtime session safely.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION = [];
session_destroy();
header("Location: login.php");
exit;
?>