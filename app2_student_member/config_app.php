<?php
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

define('APP_ROOT', realpath(__DIR__) . DIRECTORY_SEPARATOR);
define('BACKEND_PATH', realpath(dirname(__DIR__) . '/backend') . DIRECTORY_SEPARATOR);

require_once BACKEND_PATH . 'config.php';
require_once BACKEND_PATH . 'auth_functions.php';
require_once BACKEND_PATH . 'event_functions.php';
require_once BACKEND_PATH . 'registration_functions.php';
require_once BACKEND_PATH . 'duty_winner_functions.php';
require_once BACKEND_PATH . 'member_president_functions.php';

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Campus Events - Student & Member Panel');
}

if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}

if (!defined('APP_TYPE')) {
    define('APP_TYPE', 'student_member');
}

// Helper function (DEPRECATED - use absolute paths)
function getAppUrl($path = '') {
    return '/campus_event_management/app2_student_member/' . ltrim($path, '/');
}

function getAppPath($path = '') {
    return '/campus_event_management/app2_student_member/' . ltrim($path, '/');
}
?>
