<?php
/**
 * Session Management File
 * Handles user authentication and session creation
 */

session_start();

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role']);
}

// Function to check if user is admin
function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

// Function to check if user is staff
function isStaff() {
    return isLoggedIn() && $_SESSION['role'] === 'staff';
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Function to redirect if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: index.php");
        exit();
    }
}

// Function to redirect if not staff
function requireStaff() {
    requireLogin();
    if (!isStaff()) {
        header("Location: index.php");
        exit();
    }
}

// Function to create user session
function createSession($user_id, $username, $role) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;
}

// Function to destroy session
function destroySession() {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
