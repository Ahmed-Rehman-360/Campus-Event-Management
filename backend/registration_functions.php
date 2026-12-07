<?php
/**
 * Event Registration and Team Management Functions
 * Campus Event Management System
 */

// define('ACCESS_ALLOWED', true);
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}
require_once 'config.php';

/**
 * Register Student for Seminar/Workshop
 */
function registerForEvent($studentId, $eventId) {
    $conn = getDBConnection();
    
    // Check if event exists and is approved
    $eventStmt = $conn->prepare("SELECT event_type, title, event_date FROM events WHERE event_id = ? AND approval_status = 'approved' AND event_date >= CURDATE()");
    $eventStmt->bind_param("i", $eventId);
    $eventStmt->execute();
    $eventResult = $eventStmt->get_result();
    
    if ($eventResult->num_rows === 0) {
        $eventStmt->close();
        return ['success' => false, 'error' => 'Event not found or not available for registration'];
    }
    
    $event = $eventResult->fetch_assoc();
    $eventStmt->close();
    
    // Check if already registered
    $checkStmt = $conn->prepare("SELECT registration_id FROM event_registrations WHERE student_id = ? AND event_id = ?");
    $checkStmt->bind_param("ii", $studentId, $eventId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'You are already registered for this event'];
    }
    $checkStmt->close();
    
    // Register student
    $stmt = $conn->prepare("INSERT INTO event_registrations (event_id, student_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $eventId, $studentId);
    
    if ($stmt->execute()) {
        logActivity('student', $studentId, 'register_event', 'event', $eventId, "Registered for: {$event['title']}");
        $stmt->close();
        return ['success' => true, 'message' => 'Successfully registered for the event'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to register for event'];
    }
}

/**
 * Join Game Team
 */
function joinGameTeam($studentId, $teamId) {
    $conn = getDBConnection();
    
    // Get team and event info
    $teamStmt = $conn->prepare("
        SELECT gt.*, e.title, e.event_date, e.event_id
        FROM game_teams gt
        JOIN events e ON gt.event_id = e.event_id
        WHERE gt.team_id = ? AND e.approval_status = 'approved' AND e.event_date >= CURDATE()
    ");
    $teamStmt->bind_param("i", $teamId);
    $teamStmt->execute();
    $teamResult = $teamStmt->get_result();
    
    if ($teamResult->num_rows === 0) {
        $teamStmt->close();
        return ['success' => false, 'error' => 'Team or event not found'];
    }
    
    $team = $teamResult->fetch_assoc();
    $teamStmt->close();
    
    // Check if team is full
    if ($team['current_size'] >= $team['max_size']) {
        return ['success' => false, 'error' => 'Team is full. Please join another team.'];
    }
    
    // Check if student already joined any team for this event
    $checkStmt = $conn->prepare("
        SELECT tm.membership_id 
        FROM team_memberships tm
        JOIN game_teams gt ON tm.team_id = gt.team_id
        WHERE tm.student_id = ? AND gt.event_id = ?
    ");
    $checkStmt->bind_param("ii", $studentId, $team['event_id']);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'You have already joined a team for this event'];
    }
    $checkStmt->close();
    
    // Join team (trigger will update current_size)
    $stmt = $conn->prepare("INSERT INTO team_memberships (team_id, student_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $teamId, $studentId);
    
    if ($stmt->execute()) {
        logActivity('student', $studentId, 'join_team', 'team', $teamId, "Joined {$team['team_name']} for event: {$team['title']}");
        $stmt->close();
        return ['success' => true, 'message' => "Successfully joined {$team['team_name']}"];
    } else {
        $error = $conn->error;
        $stmt->close();
        
        // Check if it was a capacity issue
        if (strpos($error, 'current_size') !== false) {
            return ['success' => false, 'error' => 'Team became full while you were joining. Please try another team.'];
        }
        
        return ['success' => false, 'error' => 'Failed to join team'];
    }
}

/**
 * Leave Game Team
 */
function leaveGameTeam($studentId, $teamId) {
    $conn = getDBConnection();
    
    // Check if student is in the team
    $checkStmt = $conn->prepare("SELECT membership_id FROM team_memberships WHERE student_id = ? AND team_id = ?");
    $checkStmt->bind_param("ii", $studentId, $teamId);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'You are not a member of this team'];
    }
    $checkStmt->close();
    
    // Remove from team (trigger will update current_size)
    $stmt = $conn->prepare("DELETE FROM team_memberships WHERE student_id = ? AND team_id = ?");
    $stmt->bind_param("ii", $studentId, $teamId);
    
    if ($stmt->execute()) {
        logActivity('student', $studentId, 'leave_team', 'team', $teamId);
        $stmt->close();
        return ['success' => true, 'message' => 'Successfully left the team'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to leave team'];
    }
}

/**
 * Get Student's Registered Events
 */
function getStudentRegisteredEvents($studentId) {
    $conn = getDBConnection();
    
    // Get seminar/workshop registrations
    $stmt = $conn->prepare("
        SELECT e.*, p.society_name, er.registered_at
        FROM event_registrations er
        JOIN events e ON er.event_id = e.event_id
        JOIN presidents p ON e.president_id = p.president_id
        WHERE er.student_id = ?
        ORDER BY e.event_date DESC
    ");
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Get game team memberships
    $teamStmt = $conn->prepare("
        SELECT e.*, p.society_name, gt.team_name, gt.team_number, tm.joined_at
        FROM team_memberships tm
        JOIN game_teams gt ON tm.team_id = gt.team_id
        JOIN events e ON gt.event_id = e.event_id
        JOIN presidents p ON e.president_id = p.president_id
        WHERE tm.student_id = ?
        ORDER BY e.event_date DESC
    ");
    $teamStmt->bind_param("i", $studentId);
    $teamStmt->execute();
    $teamEvents = $teamStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $teamStmt->close();
    
    return [
        'events' => $events,
        'team_events' => $teamEvents
    ];
}

/**
 * Get Event Enrolled Students (for President)
 */
function getEventEnrolledStudents($eventId, $presidentId) {
    $conn = getDBConnection();
    
    // Verify event ownership
    $checkStmt = $conn->prepare("SELECT event_type FROM events WHERE event_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Event not found or unauthorized'];
    }
    
    $event = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    if ($event['event_type'] === 'Game') {
        // Get team members
        $stmt = $conn->prepare("
            SELECT gt.team_name, gt.team_number, gt.current_size, gt.max_size, s.name, s.email, s.registration_number, tm.joined_at
            FROM game_teams gt
            LEFT JOIN team_memberships tm ON gt.team_id = tm.team_id
            LEFT JOIN students s ON tm.student_id = s.student_id
            WHERE gt.event_id = ?
            ORDER BY gt.team_number, s.name
        ");
        $stmt->bind_param("i", $eventId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $teams = [];
        while ($row = $result->fetch_assoc()) {
            $teamKey = $row['team_number'];
            if (!isset($teams[$teamKey])) {
                $teams[$teamKey] = [
                    'team_name' => $row['team_name'],
                    'team_number' => $row['team_number'],
                    'current_size' => $row['current_size'],
                    'max_size' => $row['max_size'],
                    'members' => []
                ];
            }
            
            if ($row['name']) {
                $teams[$teamKey]['members'][] = [
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'registration_number' => $row['registration_number'],
                    'joined_at' => $row['joined_at']
                ];
            }
        }
        
        $stmt->close();
        return ['success' => true, 'type' => 'game', 'teams' => array_values($teams)];
    } else {
        // Get regular registrations
        $stmt = $conn->prepare("
            SELECT s.name, s.email, s.registration_number, s.phone_number, er.registered_at
            FROM event_registrations er
            JOIN students s ON er.student_id = s.student_id
            WHERE er.event_id = ?
            ORDER BY er.registered_at DESC
        ");
        $stmt->bind_param("i", $eventId);
        $stmt->execute();
        $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        return ['success' => true, 'type' => 'regular', 'students' => $students];
    }
}

/**
 * Get Team Details with Members
 */
function getTeamDetails($teamId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("
        SELECT gt.*, e.title as event_title, e.event_date
        FROM game_teams gt
        JOIN events e ON gt.event_id = e.event_id
        WHERE gt.team_id = ?
    ");
    $stmt->bind_param("i", $teamId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        return null;
    }
    
    $team = $result->fetch_assoc();
    $stmt->close();
    
    // Get members
    $memberStmt = $conn->prepare("
        SELECT s.student_id, s.name, s.email, s.registration_number, tm.joined_at
        FROM team_memberships tm
        JOIN students s ON tm.student_id = s.student_id
        WHERE tm.team_id = ?
        ORDER BY tm.joined_at
    ");
    $memberStmt->bind_param("i", $teamId);
    $memberStmt->execute();
    $team['members'] = $memberStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $memberStmt->close();
    
    return $team;
}

/**
 * Society Member Event Registration (similar to student but for members)
 */
function registerMemberForEvent($memberId, $eventId) {
    $conn = getDBConnection();
    
    // Check if event exists and is approved
    $eventStmt = $conn->prepare("SELECT event_type, title FROM events WHERE event_id = ? AND approval_status = 'approved' AND event_date >= CURDATE()");
    $eventStmt->bind_param("i", $eventId);
    $eventStmt->execute();
    $eventResult = $eventStmt->get_result();
    
    if ($eventResult->num_rows === 0) {
        $eventStmt->close();
        return ['success' => false, 'error' => 'Event not found or not available'];
    }
    
    $event = $eventResult->fetch_assoc();
    $eventStmt->close();
    
    // Check if already registered
    $checkStmt = $conn->prepare("SELECT registration_id FROM member_event_registrations WHERE member_id = ? AND event_id = ?");
    $checkStmt->bind_param("ii", $memberId, $eventId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Already registered'];
    }
    $checkStmt->close();
    
    // Register
    $stmt = $conn->prepare("INSERT INTO member_event_registrations (event_id, member_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $eventId, $memberId);
    
    if ($stmt->execute()) {
        logActivity('member', $memberId, 'register_event', 'event', $eventId);
        $stmt->close();
        return ['success' => true, 'message' => 'Successfully registered'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to register'];
    }
}

/**
 * Society Member Join Game Team
 */
function memberJoinGameTeam($memberId, $teamId) {
    $conn = getDBConnection();
    
    // Get team info
    $teamStmt = $conn->prepare("
        SELECT gt.*, e.event_id
        FROM game_teams gt
        JOIN events e ON gt.event_id = e.event_id
        WHERE gt.team_id = ? AND e.approval_status = 'approved' AND e.event_date >= CURDATE()
    ");
    $teamStmt->bind_param("i", $teamId);
    $teamStmt->execute();
    $teamResult = $teamStmt->get_result();
    
    if ($teamResult->num_rows === 0) {
        $teamStmt->close();
        return ['success' => false, 'error' => 'Team not found'];
    }
    
    $team = $teamResult->fetch_assoc();
    $teamStmt->close();
    
    // Check capacity
    if ($team['current_size'] >= $team['max_size']) {
        return ['success' => false, 'error' => 'Team is full'];
    }
    
    // Check if already in a team for this event
    $checkStmt = $conn->prepare("
        SELECT mtm.membership_id 
        FROM member_team_memberships mtm
        JOIN game_teams gt ON mtm.team_id = gt.team_id
        WHERE mtm.member_id = ? AND gt.event_id = ?
    ");
    $checkStmt->bind_param("ii", $memberId, $team['event_id']);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Already joined a team for this event'];
    }
    $checkStmt->close();
    
    // Join team
    $stmt = $conn->prepare("INSERT INTO member_team_memberships (team_id, member_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $teamId, $memberId);
    
    if ($stmt->execute()) {
        logActivity('member', $memberId, 'join_team', 'team', $teamId);
        $stmt->close();
        return ['success' => true, 'message' => 'Successfully joined team'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to join team'];
    }
}

/**
 * Unregister from Event
 */
function unregisterFromEvent($studentId, $eventId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("DELETE FROM event_registrations WHERE student_id = ? AND event_id = ?");
    $stmt->bind_param("ii", $studentId, $eventId);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        logActivity('student', $studentId, 'unregister_event', 'event', $eventId);
        $stmt->close();
        return ['success' => true, 'message' => 'Successfully unregistered'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Not registered for this event'];
    }
}
?>