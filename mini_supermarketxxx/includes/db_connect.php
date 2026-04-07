<?php
/**
 * Database Connection File
 * Uses MySQLi for secure database operations
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mini_supermarket');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Log error to file instead of displaying
    error_log("Database Connection Error: " . $conn->connect_error);
    die("Database connection failed. Please contact the system administrator.");
}

// Set timezone to Nigeria (Africa/Lagos)
date_default_timezone_set('Africa/Lagos');

// Set charset to utf8
$conn->set_charset("utf8");

// Function to prevent SQL injection - prepare statements
function sanitize($data, $conn) {
    return $conn->real_escape_string(trim($data));
}

// Function to hash passwords
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Format amount as Nigerian Naira currency string
function formatCurrency($amount) {
    return '₦' . number_format((float)$amount, 2);
}

// Function to verify passwords
function verifyPassword($password, $hash) {
    // If the stored value looks like a password_hash() output, use password_verify
    if (is_string($hash) && preg_match('/^\$(2y|2b|2a)\$|^\$argon2/', $hash)) {
        return password_verify($password, $hash);
    }

    // Fallback for plain-text stored passwords (temporary)
    // Compare directly. This enables logins while the DB still contains plain-text.
    if ($password === $hash) {
        return true;
    }

    return false;
}
?>
