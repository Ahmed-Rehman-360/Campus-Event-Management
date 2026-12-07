<?php
/**
 * Logout Handler
 * Campus Event Management System
 */
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}
require_once 'config_app.php';
require_once __DIR__ . '/../backend/auth_functions.php';


// Log the logout activity before destroying session
if (isset($_SESSION['user_type']) && isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_type'], $_SESSION['user_id'], 'logout');
}

// Destroy session
logout();
?>