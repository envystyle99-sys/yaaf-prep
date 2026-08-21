<?php
// logout.php
session_start();

// Include configuration
require_once 'config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

// Log user activity before logout
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $timestamp = date('Y-m-d H:i:s');
    
    // You can log logout activity here if needed
    // logActivity($user_id, 'logout', 'User logged out');
}

// Destroy all session data
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Clear any cached pages
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect to login page with logout message
$_SESSION['message'] = "You have been successfully logged out.";
$_SESSION['message_type'] = "success";

// Redirect based on referrer or to homepage
if (isset($_GET['admin']) && $_GET['admin'] == 'true') {
    header("Location: admin/login.php");
} else {
    header("Location: login.php");
}
exit();
?>