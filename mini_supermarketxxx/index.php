<?php
/**
 * Welcome/Index Page
 * Entry point - redirects users based on login status
 */

require 'includes/db_connect.php';
require 'includes/session.php';

// If user is logged in, redirect to appropriate page
if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: pos.php");
    }
    exit();
}

// Redirect to login if not logged in
header("Location: login.php");
exit();
?>
