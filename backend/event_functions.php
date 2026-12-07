<?php
/**
 * Event Management Functions
 * Campus Event Management System
 */

// define('ACCESS_ALLOWED', true);
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

require_once 'config.php';

/**
 * Create Event
 */
function createEvent($presidentId, $data, $files) {
    $conn = getDBConnection();
    $errors = [];
    
    // Validate inputs
    if (empty($data['title']) || strlen($data['title']) < 3) {
        $errors[] = "Event title must be at least 3 characters";
    }
    
    if (empty($data['venue'])) {
        $errors[] = "Venue is required";
    }
    
    if (empty($data['event_date'])) {
        $errors[] = "Event date is required";
    } elseif (strtotime($data['event_date']) < strtotime('today')) {
        $errors[] = "Event date cannot be in the past";
    }
    
    if (empty($data['event_time'])) {
        $errors[] = "Event time is required";
    }
    
    if (empty($data['host_name'])) {
        $errors[] = "Host name is required";
    }
    
    if (empty($data['event_type']) || !in_array($data['event_type'], ['Seminar', 'Workshop', 'Game'])) {
        $errors[] = "Invalid event type";
    }
    
    if (empty($data['description'])) {
        $errors[] = "Description is required";
    }
    
    if (empty($data['duration_minutes']) || $data['duration_minutes'] < 30) {
        $errors[] = "Duration must be at least 30 minutes";
    }
    
    // Calculate end time
    $eventEndTime = date('H:i:s', strtotime($data['event_time'] . " + {$data['duration_minutes']} minutes"));
    
    // Validate game-specific fields
    if ($data['event_type'] === 'Game') {
        if (empty($data['number_of_teams']) || $data['number_of_teams'] < 2) {
            $errors[] = "Games must have at least 2 teams";
        }
        if (empty($data['team_size']) || $data['team_size'] < 1) {
            $errors[] = "Team size must be at least 1";
        }
    }
    
    // Validate poster upload
    if (!isset($files['poster']) || $files['poster']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Event poster is required";
    } else {
        $fileInfo = $files['poster'];
        if ($fileInfo['size'] > MAX_FILE_SIZE) {
            $errors[] = "Poster file size exceeds 5MB limit";
        }
        if (!in_array($fileInfo['type'], ALLOWED_IMAGE_TYPES)) {
            $errors[] = "Poster must be an image (JPEG, PNG, GIF)";
        }
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    // Insert event
    $stmt = $conn->prepare("
        INSERT INTO events (president_id, title, venue, event_date, event_time, event_end_time, host_name, 
        event_type, description, duration_minutes, poster_image_path, number_of_teams, team_size, approval_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'waiting_approval')
    ");
    
    $tempPosterPath = '/uploads/events/temp/poster.jpg';
    $numberOfTeams = $data['event_type'] === 'Game' ? $data['number_of_teams'] : null;
    $teamSize = $data['event_type'] === 'Game' ? $data['team_size'] : null;
    
    $stmt->bind_param("isssssssisiii", 
        $presidentId, 
        $data['title'], 
        $data['venue'], 
        $data['event_date'], 
        $data['event_time'], 
        $eventEndTime,
        $data['host_name'], 
        $data['event_type'], 
        $data['description'], 
        $data['duration_minutes'], 
        $tempPosterPath,
        $numberOfTeams,
        $teamSize
    );
    
    if ($stmt->execute()) {
        $eventId = $conn->insert_id;
        
        // Upload poster
        $uploadDir = UPLOAD_EVENTS_DIR . $eventId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($files['poster']['name'], PATHINFO_EXTENSION);
        $fileName = 'poster.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        $dbPath = '/uploads/events/' . $eventId . '/' . $fileName;
        
        if (move_uploaded_file($files['poster']['tmp_name'], $filePath)) {
            $updateStmt = $conn->prepare("UPDATE events SET poster_image_path = ? WHERE event_id = ?");
            $updateStmt->bind_param("si", $dbPath, $eventId);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Create teams for game events
            if ($data['event_type'] === 'Game') {
                for ($i = 1; $i <= $numberOfTeams; $i++) {
                    $teamName = "Team $i";
                    $teamStmt = $conn->prepare("INSERT INTO game_teams (event_id, team_name, team_number, max_size) VALUES (?, ?, ?, ?)");
                    $teamStmt->bind_param("isii", $eventId, $teamName, $i, $teamSize);
                    $teamStmt->execute();
                    $teamStmt->close();
                }
            }
            
            // Log state change
            $historyStmt = $conn->prepare("
                INSERT INTO event_state_history (event_id, previous_status, new_status, changed_by_type, changed_by_id) 
                VALUES (?, NULL, 'waiting_approval', 'president', ?)
            ");
            $historyStmt->bind_param("ii", $eventId, $presidentId);
            $historyStmt->execute();
            $historyStmt->close();
            
            // Notify admin
            createNotification('admin', 1, 'New Event Pending Approval', "New event '{$data['title']}' is waiting for approval", 'event', $eventId);
            
            logActivity('president', $presidentId, 'create_event', 'event', $eventId, "Created event: {$data['title']}");
            
            $stmt->close();
            return ['success' => true, 'message' => 'Event created successfully and is pending approval', 'event_id' => $eventId];
        } else {
            $stmt->close();
            return ['success' => false, 'errors' => ['Failed to upload poster']];
        }
    } else {
        $stmt->close();
        return ['success' => false, 'errors' => ['Failed to create event']];
    }
}

/**
 * Update Event
 */
function updateEvent($eventId, $presidentId, $data, $files = null) {
    $conn = getDBConnection();
    $errors = [];
    
    // Check if event belongs to president
    $checkStmt = $conn->prepare("SELECT event_id FROM events WHERE event_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'errors' => ['Event not found or unauthorized']];
    }
    $checkStmt->close();
    
    // Validate inputs (same as create)
    if (empty($data['title']) || strlen($data['title']) < 3) {
        $errors[] = "Event title must be at least 3 characters";
    }
    
    if (empty($data['venue'])) {
        $errors[] = "Venue is required";
    }
    
    if (empty($data['event_date'])) {
        $errors[] = "Event date is required";
    } elseif (strtotime($data['event_date']) < strtotime('today')) {
        $errors[] = "Event date cannot be in the past";
    }
    
    if (empty($data['event_time'])) {
        $errors[] = "Event time is required";
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    $eventEndTime = date('H:i:s', strtotime($data['event_time'] . " + {$data['duration_minutes']} minutes"));
    
    // Update event and set status to waiting_approval
    $updateQuery = "
        UPDATE events SET 
        title = ?, venue = ?, event_date = ?, event_time = ?, event_end_time = ?, 
        host_name = ?, description = ?, duration_minutes = ?, approval_status = 'waiting_approval'
    ";
    
    $params = [$data['title'], $data['venue'], $data['event_date'], $data['event_time'], $eventEndTime, 
                $data['host_name'], $data['description'], $data['duration_minutes']];
    $types = "sssssssi";
    
    // Handle poster update if new file uploaded
    if (isset($files['poster']) && $files['poster']['error'] === UPLOAD_ERR_OK) {
        $fileInfo = $files['poster'];
        
        if ($fileInfo['size'] > MAX_FILE_SIZE) {
            return ['success' => false, 'errors' => ['Poster file size exceeds 5MB']];
        }
        if (!in_array($fileInfo['type'], ALLOWED_IMAGE_TYPES)) {
            return ['success' => false, 'errors' => ['Poster must be an image']];
        }
        
        $uploadDir = UPLOAD_EVENTS_DIR . $eventId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($fileInfo['name'], PATHINFO_EXTENSION);
        $fileName = 'poster_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        $dbPath = '/uploads/events/' . $eventId . '/' . $fileName;
        
        if (move_uploaded_file($fileInfo['tmp_name'], $filePath)) {
            $updateQuery .= ", poster_image_path = ?";
            $params[] = $dbPath;
            $types .= "s";
        }
    }
    
    $updateQuery .= " WHERE event_id = ?";
    $params[] = $eventId;
    $types .= "i";
    
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        // Log state change
        $historyStmt = $conn->prepare("
            INSERT INTO event_state_history (event_id, previous_status, new_status, changed_by_type, changed_by_id, change_reason) 
            VALUES (?, 'approved', 'waiting_approval', 'president', ?, 'Event edited')
        ");
        $historyStmt->bind_param("ii", $eventId, $presidentId);
        $historyStmt->execute();
        $historyStmt->close();
        
        // Notify admin
        createNotification('admin', 1, 'Event Updated - Needs Re-approval', "Event '{$data['title']}' has been edited and needs re-approval", 'event', $eventId);
        
        logActivity('president', $presidentId, 'update_event', 'event', $eventId, "Updated event: {$data['title']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'Event updated successfully and is pending re-approval'];
    } else {
        $stmt->close();
        return ['success' => false, 'errors' => ['Failed to update event']];
    }
}

/**
 * Get Event Details
 */
function getEventDetails($eventId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("
        SELECT e.*, p.name as president_name, p.society_name,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as seminar_registrations
        FROM events e
        JOIN presidents p ON e.president_id = p.president_id
        WHERE e.event_id = ?
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        return null;
    }
    
    $event = $result->fetch_assoc();
    $stmt->close();
    
    // Get teams if game
    if ($event['event_type'] === 'Game') {
        $teamsStmt = $conn->prepare("SELECT * FROM game_teams WHERE event_id = ? ORDER BY team_number");
        $teamsStmt->bind_param("i", $eventId);
        $teamsStmt->execute();
        $event['teams'] = $teamsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $teamsStmt->close();
    }
    
    // Get organizers
    $orgStmt = $conn->prepare("
        SELECT eo.*, sm.name as member_name, sd.designation_name 
        FROM event_organizers eo
        JOIN society_members sm ON eo.member_id = sm.member_id
        JOIN society_designations sd ON sm.designation_id = sd.designation_id
        WHERE eo.event_id = ?
    ");
    $orgStmt->bind_param("i", $eventId);
    $orgStmt->execute();
    $event['organizers'] = $orgStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $orgStmt->close();
    
    return $event;
}

/**
 * Get President's Events
 */
function getPresidentEvents($presidentId, $filter = []) {
    $conn = getDBConnection();
    
    $query = "SELECT * FROM events WHERE president_id = ?";
    $params = [$presidentId];
    $types = "i";
    
    if (isset($filter['status'])) {
        $query .= " AND approval_status = ?";
        $params[] = $filter['status'];
        $types .= "s";
    }
    
    if (isset($filter['type'])) {
        $query .= " AND event_type = ?";
        $params[] = $filter['type'];
        $types .= "s";
    }
    
    $query .= " ORDER BY event_date DESC, event_time DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $events = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $events;
}

/**
 * Get Upcoming Approved Events
 */
function getUpcomingEvents($filters = []) {
    $conn = getDBConnection();
    
    $query = "
        SELECT e.*, p.name as president_name, p.society_name,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
        FROM events e
        JOIN presidents p ON e.president_id = p.president_id
        WHERE e.approval_status = 'approved' AND e.event_date >= CURDATE()
    ";
    
    $params = [];
    $types = "";
    
    if (isset($filters['event_type'])) {
        $query .= " AND e.event_type = ?";
        $params[] = $filters['event_type'];
        $types .= "s";
    }
    
    if (isset($filters['society_name'])) {
        $query .= " AND p.society_name = ?";
        $params[] = $filters['society_name'];
        $types .= "s";
    }
    
    $query .= " ORDER BY e.event_date ASC, e.event_time ASC";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $events = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $events;
}

/**
 * Approve Event (Admin)
 */
function approveEvent($eventId, $adminId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("UPDATE events SET approval_status = 'approved', approved_by = ?, approved_at = NOW() WHERE event_id = ?");
    $stmt->bind_param("ii", $adminId, $eventId);
    
    if ($stmt->execute()) {
        // Get event details for notification
        $eventStmt = $conn->prepare("SELECT title, president_id FROM events WHERE event_id = ?");
        $eventStmt->bind_param("i", $eventId);
        $eventStmt->execute();
        $event = $eventStmt->get_result()->fetch_assoc();
        $eventStmt->close();
        
        // Log state change
        $historyStmt = $conn->prepare("
            INSERT INTO event_state_history (event_id, previous_status, new_status, changed_by_type, changed_by_id) 
            VALUES (?, 'waiting_approval', 'approved', 'admin', ?)
        ");
        $historyStmt->bind_param("ii", $eventId, $adminId);
        $historyStmt->execute();
        $historyStmt->close();
        
        // Notify president
        createNotification('president', $event['president_id'], 'Event Approved', "Your event '{$event['title']}' has been approved", 'event', $eventId);
        
        logActivity('admin', $adminId, 'approve_event', 'event', $eventId, "Approved event: {$event['title']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'Event approved successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to approve event'];
    }
}

/**
 * Reject Event (Admin)
 */
function rejectEvent($eventId, $adminId, $reason) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("UPDATE events SET approval_status = 'rejected', rejection_reason = ? WHERE event_id = ?");
    $stmt->bind_param("si", $reason, $eventId);
    
    if ($stmt->execute()) {
        // Get event details
        $eventStmt = $conn->prepare("SELECT title, president_id FROM events WHERE event_id = ?");
        $eventStmt->bind_param("i", $eventId);
        $eventStmt->execute();
        $event = $eventStmt->get_result()->fetch_assoc();
        $eventStmt->close();
        
        // Log state change
        $historyStmt = $conn->prepare("
            INSERT INTO event_state_history (event_id, previous_status, new_status, changed_by_type, changed_by_id, change_reason) 
            VALUES (?, 'waiting_approval', 'rejected', 'admin', ?, ?)
        ");
        $historyStmt->bind_param("iis", $eventId, $adminId, $reason);
        $historyStmt->execute();
        $historyStmt->close();
        
        // Notify president
        createNotification('president', $event['president_id'], 'Event Rejected', "Your event '{$event['title']}' has been rejected. Reason: $reason", 'event', $eventId);
        
        logActivity('admin', $adminId, 'reject_event', 'event', $eventId, "Rejected event: {$event['title']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'Event rejected'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to reject event'];
    }
}

/**
 * Delete Event
 */
function deleteEvent($eventId, $presidentId) {
    $conn = getDBConnection();
    
    // Check ownership
    $checkStmt = $conn->prepare("SELECT title FROM events WHERE event_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $eventId, $presidentId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Event not found or unauthorized'];
    }
    
    $event = $result->fetch_assoc();
    $checkStmt->close();
    
    $stmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $eventId);
    
    if ($stmt->execute()) {
        logActivity('president', $presidentId, 'delete_event', 'event', $eventId, "Deleted event: {$event['title']}");
        $stmt->close();
        return ['success' => true, 'message' => 'Event deleted successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to delete event'];
    }
}

/**
 * Get All Societies (for filters)
 */
function getAllSocieties() {
    $conn = getDBConnection();
    
    $stmt = $conn->query("SELECT DISTINCT society_name FROM presidents WHERE approval_status = 'approved' ORDER BY society_name");
    $societies = $stmt->fetch_all(MYSQLI_ASSOC);
    
    return $societies;
}
?>