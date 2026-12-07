<?php
/**
 * Application Configuration - Admin & President Panel
 * App 1 Configuration File
 */

// Prevent direct access
// if (!defined('ACCESS_ALLOWED')) {
//     define('ACCESS_ALLOWED', true);
// }

// // Define paths
// define('BACKEND_PATH', __DIR__ . '/../backend/');
// define('APP_ROOT', __DIR__ . '/');

// // Include shared backend functions
// require_once BACKEND_PATH . 'config.php';
// require_once BACKEND_PATH . 'auth_functions.php';
// require_once BACKEND_PATH . 'event_functions.php';
// require_once BACKEND_PATH . 'registration_functions.php';
// require_once BACKEND_PATH . 'duty_winner_functions.php';
// require_once BACKEND_PATH . 'member_president_functions.php';

// // App-specific settings
// if (!defined('APP_NAME')) define('APP_NAME', 'Campus Events - Admin & President Panel');
// if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');
// if (!defined('APP_TYPE')) define('APP_TYPE', 'admin_president');

// // Additional helper functions for this app
// function getAppUrl($path = '') {
//     $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
//     $host = $_SERVER['HTTP_HOST'];
//     $script = dirname($_SERVER['SCRIPT_NAME']);
//     return $protocol . "://" . $host . $script . '/' . ltrim($path, '/');
// }

// function getAppPath($path = '') {
//     // Get the base path relative to the app root
//     $scriptPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
//     $requestPath = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));
    
//     // Calculate relative path from current location to app root
//     $currentDepth = substr_count($requestPath, '/') - substr_count($scriptPath, '/');
//     $basePath = str_repeat('../', $currentDepth);
    
//     return $basePath . ltrim($path, '/');
// }



/**
 * Application Configuration - Admin & President Panel
 */

if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

// Define base path constant
define('APP_BASE', '/campus_event_management/app1_admin_president');

// Define paths
define('BACKEND_PATH', __DIR__ . '/../backend/');
define('APP_ROOT', __DIR__ . '/');

// Include shared backend functions
require_once BACKEND_PATH . 'config.php';
require_once BACKEND_PATH . 'auth_functions.php';
require_once BACKEND_PATH . 'event_functions.php';
require_once BACKEND_PATH . 'registration_functions.php';
require_once BACKEND_PATH . 'duty_winner_functions.php';
require_once BACKEND_PATH . 'member_president_functions.php';

// App-specific settings
if (!defined('APP_NAME')) define('APP_NAME', 'Campus Events - Admin & President Panel');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');
if (!defined('APP_TYPE')) define('APP_TYPE', 'admin_president');

// Helper function for creating URLs (DEPRECATED - use direct paths)
function getAppUrl($path = '') {
    return APP_BASE . '/' . ltrim($path, '/');
}

// Helper function for paths (DEPRECATED - use direct paths)
function getAppPath($path = '') {
    return APP_BASE . '/' . ltrim($path, '/');
}

?>