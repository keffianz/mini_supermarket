<?php
/**
 * Logout Page
 * Destroys session and redirects to login
 */

require 'includes/session.php';

// Destroy session and redirect
destroySession();
?>
