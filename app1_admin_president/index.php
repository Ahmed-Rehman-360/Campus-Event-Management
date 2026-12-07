<?php
/**
 * Index Page - Redirect to appropriate page
 * Campus Event Management System - Admin & President Panel
 */

define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

// If user is already logged in, redirect to dashboard
if (isLoggedIn()) {
    $user_type = getUserType();
    
    // Check if user type is allowed in this app
    if (in_array($user_type, ['admin', 'president'])) {
        redirectTo('dashboard.php');
    } else {
        // Wrong app - logout and redirect to login
        session_unset();
        session_destroy();
        redirectTo('login.php');
    }
} else {
    // Not logged in, redirect to login page
    redirectTo('login.php');
}
?>