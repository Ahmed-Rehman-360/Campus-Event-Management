<?php
/**
 * Duty Management and Winner Functions
 * Campus Event Management System
 */

// define('ACCESS_ALLOWED', true);
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

require_once 'config.php';

/**
 * Get Available Members for Duty Assignment
 * Returns members whose availability matches the event time
 */
function getAvailableMembersForDuty($presidentId, $eventId, $dutyStartTime, $dutyEndTime) {
    $conn = getDBConnection();
    
    // Get event date and day
    $eventStmt = $conn->prepare("SELECT event_date, DAYNAME(event_date) as day_name FROM events WHERE event_id = ? AND president_id = ?");
    $eventStmt->bind_param("ii", $eventId, $presidentId);
    $eventStmt->execute();
    $eventResult = $eventStmt->get_result();
    
    if ($eventResult->num_rows === 0) {
        $eventStmt->close();
        return ['success' => false, 'error' => 'Event not found'];
    }
    
    $event = $eventResult->fetch_assoc();
    $eventStmt->close();
    
    $dutyStart = new DateTime($event['event_date'] . ' ' . $dutyStartTime);
    $dutyEnd = new DateTime($event['event_date'] . ' ' . $dutyEndTime);
    
    // Get society members with their availability
    $stmt = $conn->prepare("
        SELECT DISTINCT sm.member_id, sm.name, sm.email, sd.designation_name,
        GROUP_CONCAT(CONCAT(ma.day_of_week, ' ', ma.slot_start_time, '-', ma.slot_end_time) SEPARATOR '; ') as availability
        FROM society_members sm
        JOIN society_designations sd ON sm.designation_id = sd.designation_id
        LEFT JOIN member_availability ma ON sm.member_id = ma.member_id
        WHERE sm.president_id = ? AND sm.approval_status = 'approved'
        GROUP BY sm.member_id
    ");
    $stmt->bind_param("i", $presidentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $availableMembers = [];
    $unavailableMembers = [];
    
    while ($member = $result->fetch_assoc()) {
        // Check if member has availability matching the event time
        $hasAvailability = false;
        $hasConflict = false;
        
        $availStmt = $conn->prepare("
            SELECT * FROM member_availability 
            WHERE member_id = ? AND day_of_week = ?
        ");
        $availStmt->bind_param("is", $member['member_id'], $event['day_name']);
        $availStmt->execute();
        $availResult = $availStmt->get_result();
        
        while ($slot = $availResult->fetch_assoc()) {
            $slotStart = new DateTime($event['event_date'] . ' ' . $slot['slot_start_time']);
            $slotEnd = new DateTime($event['event_date'] . ' ' . $slot['slot_end_time']);
            
            // Check if slot overlaps with duty time
            if ($dutyStart < $slotEnd && $dutyEnd > $slotStart) {
                $hasAvailability = true;
                break;
            }
        }
        $availStmt->close();
        
        // Check for existing duty conflicts
        $conflictStmt = $conn->prepare("
            SELECT COUNT(*) as conflict_count 
            FROM event_duties 
            WHERE member_id = ? AND status IN ('accepted', 'pending', 'needs_review')
            AND ((duty_start_time <= ? AND duty_end_time > ?) OR (duty_start_time < ? AND duty_end_time >= ?))
        ");
        $dutyStartStr = $dutyStart->format('Y-m-d H:i:s');
        $dutyEndStr = $dutyEnd->format('Y-m-d H:i:s');
        $conflictStmt->bind_param("issss", $member['member_id'], $dutyStartStr, $dutyStartStr, $dutyEndStr, $dutyEndStr);
        $conflictStmt->execute();
        $conflictResult = $conflictStmt->get_result()->fetch_assoc();
        $conflictStmt->close();
        
        if ($conflictResult['conflict_count'] > 0) {
            $hasConflict = true;
        }
        
        $member['has_availability'] = $hasAvailability;
        $member['has_conflict'] = $hasConflict;
        
        if ($hasAvailability && !$hasConflict) {
            $availableMembers[] = $member;
        } else {
            $unavailableMembers[] = $member;
        }
    }
    
    $stmt->close();
    
    return [
        'success' => true,
        'available' => $availableMembers,
        'unavailable' => $unavailableMembers
    ];
}

/**
 * Assign Duty to Society Member
 */
function assignDuty($presidentId, $eventId, $memberId, $description, $startTime, $endTime, $overrideConflict = false) {
    $conn = getDBConnection();
    
    // Verify event ownership
    $checkStmt = $conn->prepare("SELECT event_date, title FROM events WHERE event_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Event not found or unauthorized'];
    }
    
    $event = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Verify member belongs to president's society
    $memberStmt = $conn->prepare("SELECT name FROM society_members WHERE member_id = ? AND president_id = ? AND approval_status = 'approved'");
    $memberStmt->bind_param("ii", $memberId, $presidentId);
    $memberStmt->execute();
    $memberResult = $memberStmt->get_result();
    
    if ($memberResult->num_rows === 0) {
        $memberStmt->close();
        return ['success' => false, 'error' => 'Member not found'];
    }
    
    $member = $memberResult->fetch_assoc();
    $memberStmt->close();
    
    $dutyStart = $event['event_date'] . ' ' . $startTime;
    $dutyEnd = $event['event_date'] . ' ' . $endTime;
    
    // Check for conflicts
    $conflictStmt = $conn->prepare("
        SELECT duty_id FROM event_duties 
        WHERE member_id = ? AND status IN ('accepted', 'pending')
        AND ((duty_start_time <= ? AND duty_end_time > ?) OR (duty_start_time < ? AND duty_end_time >= ?))
    ");
    $conflictStmt->bind_param("issss", $memberId, $dutyStart, $dutyStart, $dutyEnd, $dutyEnd);
    $conflictStmt->execute();
    $hasConflict = $conflictStmt->get_result()->num_rows > 0;
    $conflictStmt->close();
    
    if ($hasConflict && !$overrideConflict) {
        return ['success' => false, 'error' => 'Member has conflicting duty assignment', 'requires_override' => true];
    }
    
    // Assign duty
    $stmt = $conn->prepare("
        INSERT INTO event_duties (event_id, member_id, duty_description, duty_start_time, duty_end_time, has_conflict, conflict_details) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $conflictDetails = $hasConflict ? 'Assigned with override despite time conflict' : null;
    $stmt->bind_param("iisssss", $eventId, $memberId, $description, $dutyStart, $dutyEnd, $hasConflict, $conflictDetails);
    
    if ($stmt->execute()) {
        $dutyId = $conn->insert_id;
        
        // Notify member
        createNotification('member', $memberId, 'New Duty Assigned', "You have been assigned a duty for event '{$event['title']}'", 'duty', $dutyId);
        
        logActivity('president', $presidentId, 'assign_duty', 'duty', $dutyId, "Assigned duty to {$member['name']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'Duty assigned successfully', 'duty_id' => $dutyId];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to assign duty'];
    }
}

/**
 * Update Duty Status by Member
 */
function updateDutyStatus($memberId, $dutyId, $status) {
    $conn = getDBConnection();
    
    if (!in_array($status, ['accepted', 'withdrawn'])) {
        return ['success' => false, 'error' => 'Invalid status'];
    }
    
    // Verify duty belongs to member
    $checkStmt = $conn->prepare("
        SELECT ed.*, e.title 
        FROM event_duties ed
        JOIN events e ON ed.event_id = e.event_id
        WHERE ed.duty_id = ? AND ed.member_id = ?
    ");
    $checkStmt->bind_param("ii", $dutyId, $memberId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Duty not found'];
    }
    
    $duty = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Update status
    $stmt = $conn->prepare("UPDATE event_duties SET status = ?, responded_at = NOW() WHERE duty_id = ?");
    $stmt->bind_param("si", $status, $dutyId);
    
    if ($stmt->execute()) {
        // Get president ID for notification
        $presidentStmt = $conn->prepare("SELECT president_id FROM events WHERE event_id = ?");
        $presidentStmt->bind_param("i", $duty['event_id']);
        $presidentStmt->execute();
        $presidentId = $presidentStmt->get_result()->fetch_assoc()['president_id'];
        $presidentStmt->close();
        
        // Notify president
        $action = $status === 'accepted' ? 'accepted' : 'withdrawn from';
        createNotification('president', $presidentId, 'Duty Status Updated', "A member has $action a duty for event '{$duty['title']}'", 'duty', $dutyId);
        
        logActivity('member', $memberId, "duty_$status", 'duty', $dutyId);
        
        $stmt->close();
        return ['success' => true, 'message' => 'Duty status updated'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to update status'];
    }
}

/**
 * Get Member's Duties
 */
function getMemberDuties($memberId, $filter = []) {
    $conn = getDBConnection();
    
    $query = "
        SELECT ed.*, e.title, e.event_date, e.event_time, e.venue, p.society_name
        FROM event_duties ed
        JOIN events e ON ed.event_id = e.event_id
        JOIN presidents p ON e.president_id = p.president_id
        WHERE ed.member_id = ?
    ";
    
    $params = [$memberId];
    $types = "i";
    
    if (isset($filter['status'])) {
        $query .= " AND ed.status = ?";
        $params[] = $filter['status'];
        $types .= "s";
    }
    
    if (isset($filter['upcoming']) && $filter['upcoming']) {
        $query .= " AND e.event_date >= CURDATE()";
    }
    
    $query .= " ORDER BY ed.duty_start_time DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $duties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $duties;
}

/**
 * Get Event Duties (for President)
 */
function getEventDuties($eventId, $presidentId) {
    $conn = getDBConnection();
    
    // Verify ownership
    $checkStmt = $conn->prepare("SELECT event_id FROM events WHERE event_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Event not found'];
    }
    $checkStmt->close();
    
    $stmt = $conn->prepare("
        SELECT ed.*, sm.name as member_name, sm.email, sd.designation_name
        FROM event_duties ed
        JOIN society_members sm ON ed.member_id = sm.member_id
        JOIN society_designations sd ON sm.designation_id = sd.designation_id
        WHERE ed.event_id = ?
        ORDER BY ed.duty_start_time, sm.name
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $duties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return ['success' => true, 'duties' => $duties];
}

/**
 * Assign Organizer to Event
 */
function assignOrganizer($presidentId, $eventId, $memberId, $role = 'Organizer') {
    $conn = getDBConnection();
    
    // Verify event ownership
    $checkStmt = $conn->prepare("SELECT title FROM events WHERE event_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Event not found'];
    }
    
    $event = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Check if already assigned
    $existStmt = $conn->prepare("SELECT organizer_id FROM event_organizers WHERE event_id = ? AND member_id = ?");
    $existStmt->bind_param("ii", $eventId, $memberId);
    $existStmt->execute();
    if ($existStmt->get_result()->num_rows > 0) {
        $existStmt->close();
        return ['success' => false, 'error' => 'Member is already assigned as organizer'];
    }
    $existStmt->close();
    
    // Assign organizer
    $stmt = $conn->prepare("INSERT INTO event_organizers (event_id, member_id, role) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $eventId, $memberId, $role);
    
    if ($stmt->execute()) {
        $organizerId = $conn->insert_id();
        
        // Notify member
        createNotification('member', $memberId, 'Organizer Assignment', "You have been assigned as organizer for event '{$event['title']}'", 'organizer', $organizerId);
        
        logActivity('president', $presidentId, 'assign_organizer', 'organizer', $organizerId);
        
        $stmt->close();
        return ['success' => true, 'message' => 'Organizer assigned successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to assign organizer'];
    }
}

/**
 * Update Organizer Status
 */
function updateOrganizerStatus($memberId, $organizerId, $status) {
    $conn = getDBConnection();
    
    if (!in_array($status, ['accepted', 'withdrawn'])) {
        return ['success' => false, 'error' => 'Invalid status'];
    }
    
    // Verify organizer assignment
    $checkStmt = $conn->prepare("
        SELECT eo.*, e.title, e.president_id 
        FROM event_organizers eo
        JOIN events e ON eo.event_id = e.event_id
        WHERE eo.organizer_id = ? AND eo.member_id = ?
    ");
    $checkStmt->bind_param("ii", $organizerId, $memberId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Organizer assignment not found'];
    }
    
    $organizer = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Update status
    $stmt = $conn->prepare("UPDATE event_organizers SET status = ?, responded_at = NOW() WHERE organizer_id = ?");
    $stmt->bind_param("si", $status, $organizerId);
    
    if ($stmt->execute()) {
        $action = $status === 'accepted' ? 'accepted' : 'declined';
        createNotification('president', $organizer['president_id'], 'Organizer Status Updated', "A member has $action organizer role for event '{$organizer['title']}'", 'organizer', $organizerId);
        
        logActivity('member', $memberId, "organizer_$status", 'organizer', $organizerId);
        
        $stmt->close();
        return ['success' => true, 'message' => 'Status updated successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to update status'];
    }
}

/**
 * Announce Game Winners
 */
function announceWinners($presidentId, $eventId, $winners) {
    $conn = getDBConnection();
    
    // Verify event ownership and it's a game
    $checkStmt = $conn->prepare("SELECT title, event_type FROM events WHERE event_id = ? AND president_id = ? AND event_type = 'Game'");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Event not found or not a game event'];
    }
    
    $event = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Clear existing winners
    $clearStmt = $conn->prepare("DELETE FROM game_winners WHERE event_id = ?");
    $clearStmt->bind_param("i", $eventId);
    $clearStmt->execute();
    $clearStmt->close();
    
    // Insert new winners
    $stmt = $conn->prepare("INSERT INTO game_winners (event_id, team_id, student_id, placement, award_title) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($winners as $winner) {
        $teamId = $winner['type'] === 'team' ? $winner['id'] : null;
        $studentId = $winner['type'] === 'student' ? $winner['id'] : null;
        $placement = $winner['placement'];
        $awardTitle = $winner['award_title'] ?? null;
        
        $stmt->bind_param("iiiis", $eventId, $teamId, $studentId, $placement, $awardTitle);
        $stmt->execute();
    }
    
    $stmt->close();
    
    logActivity('president', $presidentId, 'announce_winners', 'event', $eventId, "Announced winners for: {$event['title']}");
    
    return ['success' => true, 'message' => 'Winners announced successfully'];
}

/**
 * Get Event Winners
 */
function getEventWinners($eventId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("
        SELECT gw.*, gt.team_name, s.name as student_name, s.registration_number
        FROM game_winners gw
        LEFT JOIN game_teams gt ON gw.team_id = gt.team_id
        LEFT JOIN students s ON gw.student_id = s.student_id
        WHERE gw.event_id = ?
        ORDER BY gw.placement
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $winners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $winners;
}

/**
 * Get All Game Winners (for students to view)
 */
function getAllGameWinners($filters = []) {
    $conn = getDBConnection();
    
    $query = "
        SELECT e.event_id, e.title, e.event_date, p.society_name,
        gw.placement, gw.award_title, gt.team_name, s.name as student_name
        FROM game_winners gw
        JOIN events e ON gw.event_id = e.event_id
        JOIN presidents p ON e.president_id = p.president_id
        LEFT JOIN game_teams gt ON gw.team_id = gt.team_id
        LEFT JOIN students s ON gw.student_id = s.student_id
        WHERE e.event_date <= CURDATE()
    ";
    
    $params = [];
    $types = "";
    
    if (isset($filters['society_name'])) {
        $query .= " AND p.society_name = ?";
        $params[] = $filters['society_name'];
        $types .= "s";
    }
    
    $query .= " ORDER BY e.event_date DESC, gw.placement";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $winners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Group by event
    $groupedWinners = [];
    foreach ($winners as $winner) {
        $eventId = $winner['event_id'];
        if (!isset($groupedWinners[$eventId])) {
            $groupedWinners[$eventId] = [
                'event_id' => $winner['event_id'],
                'title' => $winner['title'],
                'event_date' => $winner['event_date'],
                'society_name' => $winner['society_name'],
                'winners' => []
            ];
        }
        
        $groupedWinners[$eventId]['winners'][] = [
            'placement' => $winner['placement'],
            'award_title' => $winner['award_title'],
            'team_name' => $winner['team_name'],
            'student_name' => $winner['student_name']
        ];
    }
    
    return array_values($groupedWinners);
}
?>