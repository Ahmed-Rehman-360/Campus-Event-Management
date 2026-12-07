<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$user_type = getUserType();
$user_id = getUserId();

$team_id = isset($_GET['team_id']) ? (int)$_GET['team_id'] : 0;

if (!$team_id) {
    $_SESSION['error_message'] = 'Invalid team ID';
    redirectTo(getAppPath('events.php'));
}

// Get team details
$team = getTeamDetails($team_id);
if (!$team) {
    $_SESSION['error_message'] = 'Team not found';
    redirectTo(getAppPath('events.php'));
}

// Join team
if ($user_type === 'student') {
    $result = joinGameTeam($user_id, $team_id);
} else {
    $result = memberJoinGameTeam($user_id, $team_id);
}

if ($result['success']) {
    $_SESSION['success_message'] = $result['message'];
} else {
    $_SESSION['error_message'] = $result['error'];
}

redirectTo(getAppPath('event_details.php?id=' . $team['event_id']));
?>