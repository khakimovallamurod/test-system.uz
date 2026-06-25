<?php
require_once 'config.php';
require_once 'includes/auth.php';

// If user is logged in, redirect to their respective dashboard
if (is_logged_in()) {
    if (has_role('teacher')) {
        header("Location: " . BASE_URL . "teacher/dashboard.php");
    } else if (has_role('user')) {
        header("Location: " . BASE_URL . "user/dashboard.php");
    } else {
        // Invalid session role
        session_unset();
        session_destroy();
        header("Location: " . BASE_URL . "login.php");
    }
} else {
    // If not logged in, redirect to login page
    header("Location: " . BASE_URL . "login.php");
}
exit;
?>
