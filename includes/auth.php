<?php
// includes/auth.php

// Helper function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Redirect if not logged in
function require_login() {
    if (!is_logged_in()) {
        header("Location: " . BASE_URL . "login.php");
        exit;
    }
}

// Check role
function has_role($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

// Redirect based on role to prevent unauthorized access
function check_role_access($required_role) {
    if (!has_role($required_role)) {
        if (has_role('admin')) {
            header("Location: " . BASE_URL . "admin/dashboard.php");
        } else if (has_role('teacher')) {
            header("Location: " . BASE_URL . "teacher/dashboard.php");
        } else if (has_role('user')) {
            header("Location: " . BASE_URL . "user/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "login.php");
        }
        exit;
    }
}

// Check session timeout (e.g., 30 minutes)
function check_session_timeout() {
    $timeout_duration = 1800; // 30 minutes in seconds
    
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
        // Last request was more than 30 minutes ago
        session_unset();     // unset $_SESSION variable for the run-time 
        session_destroy();   // destroy session data in storage
        header("Location: " . BASE_URL . "login.php?timeout=1");
        exit;
    }
    $_SESSION['LAST_ACTIVITY'] = time(); // update last activity time stamp
}

// Function to handle secure login verification
function login_user($phone, $password, $db) {
    $phone = $db->escape($phone);
    
    // Check users table
    $user = $db->get_data_by_table('users', ['phone' => $phone]);
    
    // Check md5 password
    if ($user && md5($password) === $user['password']) {
        // Setup session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['phone'] = $user['phone'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['LAST_ACTIVITY'] = time();
        
        return $user['role'];
    }
    
    return false;
}
?>
