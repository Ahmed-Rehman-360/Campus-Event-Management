<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$user_type = getUserType();
$user_id = getUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['event_id']) || !isset($_POST['action'])) {
    $_SESSION['error_message'] = 'Invalid request';
    redirectTo(getAppPath('events.php'));
}

$event_id = (int)$_POST['event_id'];
$action = $_POST['action'];

if ($action === 'register') {
    if ($user_type === 'student') {
        $result = registerForEvent($user_id, $event_id);
    } else {
        $result = registerMemberForEvent($user_id, $event_id);
    }
} elseif ($action === 'unregister') {
    if ($user_type === 'student') {
        $result = unregisterFromEvent($user_id, $event_id);
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("DELETE FROM member_event_registrations WHERE member_id = ? AND event_id = ?");
        $stmt->bind_param("ii", $user_id, $event_id);
        $result = ['success' => $stmt->execute()];
        $stmt->close();
        if (!$result['success']) {
            $result['error'] = 'Failed to unregister';
        } else {
            $result['message'] = 'Successfully unregistered';
        }
    }
} else {
    $result = ['success' => false, 'error' => 'Invalid action'];
}

if ($result['success']) {
    $_SESSION['success_message'] = $result['message'];
} else {
    $_SESSION['error_message'] = $result['error'];
}

redirectTo(getAppPath('event_details.php?id=' . $event_id));
?>