<?php
/**
 * President - Delete Event
 * Handle event deletion
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $event_id = (int)$_POST['event_id'];
    
    $result = deleteEvent($event_id, $president_id);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['error'];
    }
} else {
    $_SESSION['error_message'] = 'Invalid request';
}

redirectTo(getAppPath('/campus_event_management/app1_admin_president/president/events.php'));
?>