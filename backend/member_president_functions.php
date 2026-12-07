<?php
/**
 * Society Member and President Management Functions
 * Campus Event Management System
 */

// define('ACCESS_ALLOWED', true);
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

require_once 'config.php';

/**
 * Get Society Designations by President
 */
function getSocietyDesignations($presidentId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT * FROM society_designations WHERE president_id = ? ORDER BY designation_name");
    $stmt->bind_param("i", $presidentId);
    $stmt->execute();
    $designations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $designations;
}

/**
 * Add Society Designation
 */
function addDesignation($presidentId, $designationName) {
    $conn = getDBConnection();
    
    if (empty($designationName) || strlen($designationName) < 2) {
        return ['success' => false, 'error' => 'Designation name must be at least 2 characters'];
    }
    
    // Check if designation already exists
    $checkStmt = $conn->prepare("SELECT designation_id FROM society_designations WHERE president_id = ? AND designation_name = ?");
    $checkStmt->bind_param("is", $presidentId, $designationName);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Designation already exists'];
    }
    $checkStmt->close();
    
    $stmt = $conn->prepare("INSERT INTO society_designations (president_id, designation_name) VALUES (?, ?)");
    $stmt->bind_param("is", $presidentId, $designationName);
    
    if ($stmt->execute()) {
        logActivity('president', $presidentId, 'add_designation', 'designation', $conn->insert_id, "Added designation: $designationName");
        $stmt->close();
        return ['success' => true, 'message' => 'Designation added successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to add designation'];
    }
}

/**
 * Society Member Signup
 */
function societyMemberSignup($data, $files) {
    $conn = getDBConnection();
    $errors = [];
    
    // Validate inputs
    if (empty($data['name']) || strlen($data['name']) < 3) {
        $errors[] = "Name must be at least 3 characters";
    }
    
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address";
    }
    
    if (empty($data['registration_number']) || !preg_match('/^FA\d{2}-[A-Z]{3}-\d{3}$/', $data['registration_number'])) {
        $errors[] = "Invalid registration number format";
    }
    
    if (empty($data['phone_number']) || !preg_match('/^\+92-\d{3}-\d{7}$/', $data['phone_number'])) {
        $errors[] = "Invalid phone number format";
    }
    
    if (empty($data['password']) || strlen($data['password']) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    
    if ($data['password'] !== $data['confirm_password']) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($data['president_id'])) {
        $errors[] = "Society selection is required";
    }
    
    if (empty($data['designation_id'])) {
        $errors[] = "Designation selection is required";
    }
    
    // Check duplicate email and registration number
    $checkStmt = $conn->prepare("SELECT email FROM presidents WHERE email = ? UNION SELECT email FROM students WHERE email = ? UNION SELECT email FROM society_members WHERE email = ?");
    $checkStmt->bind_param("sss", $data['email'], $data['email'], $data['email']);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    $checkStmt->close();
    
    $checkStmt = $conn->prepare("SELECT registration_number FROM presidents WHERE registration_number = ? UNION SELECT registration_number FROM students WHERE registration_number = ? UNION SELECT registration_number FROM society_members WHERE registration_number = ?");
    $checkStmt->bind_param("sss", $data['registration_number'], $data['registration_number'], $data['registration_number']);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $errors[] = "Registration number already registered";
    }
    $checkStmt->close();
    
    // Validate file uploads
    if (!isset($files['student_card']) || $files['student_card']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Student card is required";
    }
    
    if (!isset($files['timetable']) || $files['timetable']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Timetable image is required";
    }
    
    // Validate slot availability data
    if (empty($data['available_slots']) || !is_array($data['available_slots'])) {
        $errors[] = "Weekly slot availability is required";
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    // Insert member
    $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);
    $tempStudentCardPath = '/uploads/verification/temp/student_card.jpg';
    $tempTimetablePath = '/uploads/verification/temp/timetable.jpg';
    
    $stmt = $conn->prepare("
        INSERT INTO society_members (name, email, password_hash, registration_number, phone_number, 
        president_id, designation_id, student_card_path, timetable_image_path) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("sssssiiss", 
        $data['name'], $data['email'], $passwordHash, $data['registration_number'], 
        $data['phone_number'], $data['president_id'], $data['designation_id'], 
        $tempStudentCardPath, $tempTimetablePath
    );
    
    if ($stmt->execute()) {
        $memberId = $conn->insert_id;
        
        // Create upload directory
        $uploadDir = UPLOAD_VERIFICATION_DIR . $memberId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Upload student card
        $studentCardExt = pathinfo($files['student_card']['name'], PATHINFO_EXTENSION);
        $studentCardName = 'student_card.' . $studentCardExt;
        $studentCardPath = $uploadDir . $studentCardName;
        $studentCardDbPath = '/uploads/verification/' . $memberId . '/' . $studentCardName;
        
        // Upload timetable
        $timetableExt = pathinfo($files['timetable']['name'], PATHINFO_EXTENSION);
        $timetableName = 'timetable.' . $timetableExt;
        $timetablePath = $uploadDir . $timetableName;
        $timetableDbPath = '/uploads/verification/' . $memberId . '/' . $timetableName;
        
        if (move_uploaded_file($files['student_card']['tmp_name'], $studentCardPath) &&
            move_uploaded_file($files['timetable']['tmp_name'], $timetablePath)) {
            
            // Update file paths
            $updateStmt = $conn->prepare("UPDATE society_members SET student_card_path = ?, timetable_image_path = ? WHERE member_id = ?");
            $updateStmt->bind_param("ssi", $studentCardDbPath, $timetableDbPath, $memberId);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Insert availability slots
            global $SLOT_TIMINGS;
            $availStmt = $conn->prepare("INSERT INTO member_availability (member_id, day_of_week, slot_number, slot_start_time, slot_end_time) VALUES (?, ?, ?, ?, ?)");
            
            foreach ($data['available_slots'] as $slotKey) {
                // Format: Monday_1, Tuesday_3, etc.
                list($day, $slotNum) = explode('_', $slotKey);
                $slotNum = (int)$slotNum;
                
                if (isset($SLOT_TIMINGS[$slotNum])) {
                    $availStmt->bind_param("isiss", $memberId, $day, $slotNum, 
                        $SLOT_TIMINGS[$slotNum]['start'], $SLOT_TIMINGS[$slotNum]['end']);
                    $availStmt->execute();
                }
            }
            $availStmt->close();
            
            // Notify president
            createNotification('president', $data['president_id'], 'New Member Signup', 
                "New member signup request from {$data['name']}", 'member', $memberId);
            
            logActivity('member', $memberId, 'signup');
            
            $stmt->close();
            return ['success' => true, 'message' => 'Signup successful! Your request is pending president approval.'];
        } else {
            $stmt->close();
            return ['success' => false, 'errors' => ['Failed to upload files']];
        }
    } else {
        $stmt->close();
        return ['success' => false, 'errors' => ['Failed to create account']];
    }
}

/**
 * Get Pending Member Signups for President
 */
function getPendingMemberSignups($presidentId) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("
        SELECT sm.*, sd.designation_name 
        FROM society_members sm
        JOIN society_designations sd ON sm.designation_id = sd.designation_id
        WHERE sm.president_id = ? AND sm.approval_status = 'pending'
        ORDER BY sm.created_at DESC
    ");
    $stmt->bind_param("i", $presidentId);
    $stmt->execute();
    $members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Get availability for each member
    foreach ($members as &$member) {
        $availStmt = $conn->prepare("
            SELECT day_of_week, slot_number, slot_start_time, slot_end_time 
            FROM member_availability 
            WHERE member_id = ?
            ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), slot_number
        ");
        $availStmt->bind_param("i", $member['member_id']);
        $availStmt->execute();
        $member['availability'] = $availStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $availStmt->close();
    }
    
    return $members;
}

/**
 * Approve Society Member
 */
function approveMember($presidentId, $memberId) {
    $conn = getDBConnection();
    
    // Verify member belongs to president's society
    $checkStmt = $conn->prepare("SELECT name FROM society_members WHERE member_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $memberId, $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Member not found'];
    }
    
    $member = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    $stmt = $conn->prepare("UPDATE society_members SET approval_status = 'approved', approved_by = ?, approved_at = NOW() WHERE member_id = ?");
    $stmt->bind_param("ii", $presidentId, $memberId);
    
    if ($stmt->execute()) {
        createNotification('member', $memberId, 'Account Approved', 'Your society member account has been approved. You can now login.', 'member', $memberId);
        
        logActivity('president', $presidentId, 'approve_member', 'member', $memberId, "Approved: {$member['name']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'Member approved successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to approve member'];
    }
}

/**
 * Reject Society Member
 */
function rejectMember($presidentId, $memberId, $reason = null) {
    $conn = getDBConnection();
    
    $checkStmt = $conn->prepare("SELECT name FROM society_members WHERE member_id = ? AND president_id = ?");
    $checkStmt->bind_param("ii", $memberId, $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'Member not found'];
    }
    
    $member = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    $stmt = $conn->prepare("UPDATE society_members SET approval_status = 'rejected' WHERE member_id = ?");
    $stmt->bind_param("i", $memberId);
    
    if ($stmt->execute()) {
        $message = $reason ? "Your application has been rejected. Reason: $reason" : "Your application has been rejected.";
        createNotification('member', $memberId, 'Account Rejected', $message, 'member', $memberId);
        
        logActivity('president', $presidentId, 'reject_member', 'member', $memberId, "Rejected: {$member['name']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'Member rejected'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to reject member'];
    }
}

/**
 * Get All Society Members
 */
function getSocietyMembers($presidentId, $filters = []) {
    $conn = getDBConnection();
    
    $query = "
        SELECT sm.*, sd.designation_name 
        FROM society_members sm
        JOIN society_designations sd ON sm.designation_id = sd.designation_id
        WHERE sm.president_id = ?
    ";
    
    $params = [$presidentId];
    $types = "i";
    
    if (isset($filters['status'])) {
        $query .= " AND sm.approval_status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    } else {
        $query .= " AND sm.approval_status = 'approved'";
    }
    
    $query .= " ORDER BY sm.name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $members;
}

/**
 * Remove Society Member
 */
function removeMember($presidentId, $memberId) {
    $conn = getDBConnection();
    
    // Check if member has any accepted duties
    $dutyCheckStmt = $conn->prepare("
        SELECT COUNT(*) as duty_count 
        FROM event_duties ed
        JOIN events e ON ed.event_id = e.event_id
        WHERE ed.member_id = ? AND e.president_id = ? AND ed.status = 'accepted' AND e.event_date >= CURDATE()
    ");
    $dutyCheckStmt->bind_param("ii", $memberId, $presidentId);
    $dutyCheckStmt->execute();
    $dutyResult = $dutyCheckStmt->get_result()->fetch_assoc();
    $dutyCheckStmt->close();
    
    if ($dutyResult['duty_count'] > 0) {
        return ['success' => false, 'error' => 'Cannot remove member with active accepted duties'];
    }
    
    // Get member info
    $memberStmt = $conn->prepare("SELECT name FROM society_members WHERE member_id = ? AND president_id = ?");
    $memberStmt->bind_param("ii", $memberId, $presidentId);
    $memberStmt->execute();
    $memberResult = $memberStmt->get_result();
    
    if ($memberResult->num_rows === 0) {
        $memberStmt->close();
        return ['success' => false, 'error' => 'Member not found'];
    }
    
    $member = $memberResult->fetch_assoc();
    $memberStmt->close();
    
    // Delete member
    $stmt = $conn->prepare("DELETE FROM society_members WHERE member_id = ?");
    $stmt->bind_param("i", $memberId);
    
    if ($stmt->execute()) {
        logActivity('president', $presidentId, 'remove_member', 'member', $memberId, "Removed: {$member['name']}");
        $stmt->close();
        return ['success' => true, 'message' => 'Member removed successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to remove member'];
    }
}

/**
 * Get Pending President Signups (for Admin)
 */
function getPendingPresidentSignups() {
    $conn = getDBConnection();
    
    $stmt = $conn->query("
        SELECT * FROM presidents 
        WHERE approval_status = 'pending' 
        ORDER BY created_at DESC
    ");
    $presidents = $stmt->fetch_all(MYSQLI_ASSOC);
    
    return $presidents;
}

/**
 * Approve President (Admin)
 */
function approvePresident($adminId, $presidentId) {
    $conn = getDBConnection();
    
    $checkStmt = $conn->prepare("SELECT name, society_name FROM presidents WHERE president_id = ?");
    $checkStmt->bind_param("i", $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'President not found'];
    }
    
    $president = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    $stmt = $conn->prepare("UPDATE presidents SET approval_status = 'approved', approved_by = ?, approved_at = NOW() WHERE president_id = ?");
    $stmt->bind_param("ii", $adminId, $presidentId);
    
    if ($stmt->execute()) {
        createNotification('president', $presidentId, 'Account Approved', "Your president account for {$president['society_name']} has been approved. You can now login.", 'president', $presidentId);
        
        logActivity('admin', $adminId, 'approve_president', 'president', $presidentId, "Approved: {$president['name']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'President approved successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to approve president'];
    }
}

/**
 * Reject President (Admin)
 */
function rejectPresident($adminId, $presidentId, $reason = null) {
    $conn = getDBConnection();
    
    $checkStmt = $conn->prepare("SELECT name FROM presidents WHERE president_id = ?");
    $checkStmt->bind_param("i", $presidentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        return ['success' => false, 'error' => 'President not found'];
    }
    
    $president = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    $stmt = $conn->prepare("UPDATE presidents SET approval_status = 'rejected' WHERE president_id = ?");
    $stmt->bind_param("i", $presidentId);
    
    if ($stmt->execute()) {
        $message = $reason ? "Your president application has been rejected. Reason: $reason" : "Your president application has been rejected.";
        createNotification('president', $presidentId, 'Account Rejected', $message, 'president', $presidentId);
        
        logActivity('admin', $adminId, 'reject_president', 'president', $presidentId, "Rejected: {$president['name']}");
        
        $stmt->close();
        return ['success' => true, 'message' => 'President rejected'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to reject president'];
    }
}

/**
 * Update Profile
 */
function updateProfile($userType, $userId, $data, $files = null) {
    $conn = getDBConnection();
    
    $table = '';
    $idColumn = '';
    
    switch ($userType) {
        case 'admin':
            $table = 'admins';
            $idColumn = 'admin_id';
            break;
        case 'president':
            $table = 'presidents';
            $idColumn = 'president_id';
            break;
        case 'student':
            $table = 'students';
            $idColumn = 'student_id';
            break;
        case 'member':
            $table = 'society_members';
            $idColumn = 'member_id';
            break;
        default:
            return ['success' => false, 'error' => 'Invalid user type'];
    }
    
    $updateFields = [];
    $params = [];
    $types = "";
    
    if (isset($data['name']) && !empty($data['name'])) {
        $updateFields[] = "name = ?";
        $params[] = $data['name'];
        $types .= "s";
    }
    
    if (isset($data['phone_number']) && !empty($data['phone_number'])) {
        $updateFields[] = "phone_number = ?";
        $params[] = $data['phone_number'];
        $types .= "s";
    }
    
    // Handle profile image upload
    if (isset($files['profile_image']) && $files['profile_image']['error'] === UPLOAD_ERR_OK) {
        $fileInfo = $files['profile_image'];
        
        if ($fileInfo['size'] <= MAX_FILE_SIZE && in_array($fileInfo['type'], ALLOWED_IMAGE_TYPES)) {
            $uploadDir = UPLOAD_USERS_DIR . $userId . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileExtension = pathinfo($fileInfo['name'], PATHINFO_EXTENSION);
            $fileName = 'profile_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;
            $dbPath = '/uploads/users/' . $userId . '/' . $fileName;
            
            if (move_uploaded_file($fileInfo['tmp_name'], $filePath)) {
                $updateFields[] = "profile_image = ?";
                $params[] = $dbPath;
                $types .= "s";
            }
        }
    }
    
    if (empty($updateFields)) {
        return ['success' => false, 'error' => 'No fields to update'];
    }
    
    $query = "UPDATE $table SET " . implode(", ", $updateFields) . " WHERE $idColumn = ?";
    $params[] = $userId;
    $types .= "i";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        logActivity($userType, $userId, 'update_profile');
        $stmt->close();
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'error' => 'Failed to update profile'];
    }
}

/**
 * Get User Profile
 */
function getUserProfile($userType, $userId) {
    $conn = getDBConnection();
    
    $table = '';
    $idColumn = '';
    
    switch ($userType) {
        case 'admin':
            $table = 'admins';
            $idColumn = 'admin_id';
            break;
        case 'president':
            $table = 'presidents';
            $idColumn = 'president_id';
            break;
        case 'student':
            $table = 'students';
            $idColumn = 'student_id';
            break;
        case 'member':
            $table = 'society_members';
            $idColumn = 'member_id';
            break;
        default:
            return null;
    }
    
    $stmt = $conn->prepare("SELECT * FROM $table WHERE $idColumn = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        return null;
    }
    
    $profile = $result->fetch_assoc();
    $stmt->close();
    
    return $profile;
}
?>