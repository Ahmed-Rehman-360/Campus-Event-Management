<?php
/**
 * Authentication Functions
 * Campus Event Management System
 */

// define('ACCESS_ALLOWED', true);
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}
require_once 'config.php';

/**
 * Hash password securely
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate registration number format
 */
function isValidRegistrationNumber($regNo) {
    // Format: FAxx-XXX-xxx (e.g., FA21-BCS-001)
    return preg_match('/^FA\d{2}-[A-Z]{3}-\d{3}$/', $regNo);
}

/**
 * Validate phone number format
 */
function isValidPhoneNumber($phone) {
    // Pakistan phone format: +92-xxx-xxxxxxx
    return preg_match('/^\+92-\d{3}-\d{7}$/', $phone);
}

/**
 * Admin Login
 */
function adminLogin($email, $password) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT admin_id, name, password_hash FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        
        if (verifyPassword($password, $admin['password_hash'])) {
            $_SESSION['user_id'] = $admin['admin_id'];
            $_SESSION['user_type'] = 'admin';
            $_SESSION['user_name'] = $admin['name'];
            
            logActivity('admin', $admin['admin_id'], 'login');
            
            $stmt->close();
            return ['success' => true, 'user' => $admin];
        }
    }
    
    $stmt->close();
    return ['success' => false, 'error' => 'Invalid email or password'];
}

/**
 * President Login
 */
function presidentLogin($email, $password) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT president_id, name, society_name, password_hash, approval_status FROM presidents WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $president = $result->fetch_assoc();
        
        if ($president['approval_status'] !== 'approved') {
            $stmt->close();
            return ['success' => false, 'error' => 'Your account is pending approval or has been rejected'];
        }
        
        if (verifyPassword($password, $president['password_hash'])) {
            $_SESSION['user_id'] = $president['president_id'];
            $_SESSION['user_type'] = 'president';
            $_SESSION['user_name'] = $president['name'];
            $_SESSION['society_name'] = $president['society_name'];
            
            logActivity('president', $president['president_id'], 'login');
            
            $stmt->close();
            return ['success' => true, 'user' => $president];
        }
    }
    
    $stmt->close();
    return ['success' => false, 'error' => 'Invalid email or password'];
}

/**
 * Student Login
 */
function studentLogin($email, $password) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT student_id, name, password_hash FROM students WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $student = $result->fetch_assoc();
        
        if (verifyPassword($password, $student['password_hash'])) {
            $_SESSION['user_id'] = $student['student_id'];
            $_SESSION['user_type'] = 'student';
            $_SESSION['user_name'] = $student['name'];
            
            logActivity('student', $student['student_id'], 'login');
            
            $stmt->close();
            return ['success' => true, 'user' => $student];
        }
    }
    
    $stmt->close();
    return ['success' => false, 'error' => 'Invalid email or password'];
}

/**
 * Society Member Login
 */
function memberLogin($email, $password) {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("
        SELECT m.member_id, m.name, m.password_hash, m.approval_status, p.society_name 
        FROM society_members m
        JOIN presidents p ON m.president_id = p.president_id
        WHERE m.email = ?
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $member = $result->fetch_assoc();
        
        if ($member['approval_status'] !== 'approved') {
            $stmt->close();
            return ['success' => false, 'error' => 'Your account is pending approval or has been rejected'];
        }
        
        if (verifyPassword($password, $member['password_hash'])) {
            $_SESSION['user_id'] = $member['member_id'];
            $_SESSION['user_type'] = 'member';
            $_SESSION['user_name'] = $member['name'];
            $_SESSION['society_name'] = $member['society_name'];
            
            logActivity('member', $member['member_id'], 'login');
            
            $stmt->close();
            return ['success' => true, 'user' => $member];
        }
    }
    
    $stmt->close();
    return ['success' => false, 'error' => 'Invalid email or password'];
}

/**
 * President Signup
 */
function presidentSignup($data, $files) {
    $conn = getDBConnection();
    $errors = [];
    
    // Validate inputs
    if (empty($data['name']) || strlen($data['name']) < 3) {
        $errors[] = "Name must be at least 3 characters";
    }
    
    if (empty($data['society_name']) || strlen($data['society_name']) < 3) {
        $errors[] = "Society name must be at least 3 characters";
    }
    
    if (empty($data['email']) || !isValidEmail($data['email'])) {
        $errors[] = "Invalid email address";
    }
    
    if (empty($data['registration_number']) || !isValidRegistrationNumber($data['registration_number'])) {
        $errors[] = "Invalid registration number format (e.g., FA21-BCS-001)";
    }
    
    if (empty($data['phone_number']) || !isValidPhoneNumber($data['phone_number'])) {
        $errors[] = "Invalid phone number format (e.g., +92-300-1234567)";
    }
    
    if (empty($data['password']) || strlen($data['password']) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    
    if ($data['password'] !== $data['confirm_password']) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT email FROM presidents WHERE email = ? UNION SELECT email FROM students WHERE email = ? UNION SELECT email FROM society_members WHERE email = ?");
    $stmt->bind_param("sss", $data['email'], $data['email'], $data['email']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    $stmt->close();
    
    // Check if registration number already exists
    $stmt = $conn->prepare("SELECT registration_number FROM presidents WHERE registration_number = ? UNION SELECT registration_number FROM students WHERE registration_number = ? UNION SELECT registration_number FROM society_members WHERE registration_number = ?");
    $stmt->bind_param("sss", $data['registration_number'], $data['registration_number'], $data['registration_number']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Registration number already registered";
    }
    $stmt->close();
    
    // Validate society card upload
    if (!isset($files['society_card']) || $files['society_card']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Society card image is required";
    } else {
        $fileInfo = $files['society_card'];
        if ($fileInfo['size'] > MAX_FILE_SIZE) {
            $errors[] = "Society card file size exceeds 5MB limit";
        }
        if (!in_array($fileInfo['type'], ALLOWED_IMAGE_TYPES)) {
            $errors[] = "Society card must be an image (JPEG, PNG, GIF)";
        }
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    // Insert president
    $passwordHash = hashPassword($data['password']);
    
    $stmt = $conn->prepare("INSERT INTO presidents (name, society_name, email, password_hash, registration_number, phone_number, society_card_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $tempPath = '/uploads/verification/temp/society_card.jpg';
    $stmt->bind_param("sssssss", $data['name'], $data['society_name'], $data['email'], $passwordHash, $data['registration_number'], $data['phone_number'], $tempPath);
    
    if ($stmt->execute()) {
        $presidentId = $conn->insert_id;
        
        // Upload society card
        $uploadDir = UPLOAD_VERIFICATION_DIR . $presidentId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($files['society_card']['name'], PATHINFO_EXTENSION);
        $fileName = 'society_card.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        $dbPath = '/uploads/verification/' . $presidentId . '/' . $fileName;
        
        if (move_uploaded_file($files['society_card']['tmp_name'], $filePath)) {
            // Update with actual path
            $updateStmt = $conn->prepare("UPDATE presidents SET society_card_path = ? WHERE president_id = ?");
            $updateStmt->bind_param("si", $dbPath, $presidentId);
            $updateStmt->execute();
            $updateStmt->close();
            
            createNotification('admin', 1, 'New President Signup', "New president signup request from {$data['name']} for {$data['society_name']}", 'president', $presidentId);
            
            logActivity('president', $presidentId, 'signup');
            
            $stmt->close();
            return ['success' => true, 'message' => 'Signup successful! Your account is pending admin approval.'];
        } else {
            $stmt->close();
            return ['success' => false, 'errors' => ['Failed to upload society card']];
        }
    } else {
        $stmt->close();
        return ['success' => false, 'errors' => ['Database error occurred']];
    }
}

/**
 * Student Signup
 */
function studentSignup($data, $files) {
    $conn = getDBConnection();
    $errors = [];
    
    // Validate inputs
    if (empty($data['name']) || strlen($data['name']) < 3) {
        $errors[] = "Name must be at least 3 characters";
    }
    
    if (empty($data['email']) || !isValidEmail($data['email'])) {
        $errors[] = "Invalid email address";
    }
    
    if (empty($data['registration_number']) || !isValidRegistrationNumber($data['registration_number'])) {
        $errors[] = "Invalid registration number format";
    }
    
    if (empty($data['phone_number']) || !isValidPhoneNumber($data['phone_number'])) {
        $errors[] = "Invalid phone number format";
    }
    
    if (empty($data['password']) || strlen($data['password']) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    
    if ($data['password'] !== $data['confirm_password']) {
        $errors[] = "Passwords do not match";
    }
    
    // Check duplicates
    $stmt = $conn->prepare("SELECT email FROM presidents WHERE email = ? UNION SELECT email FROM students WHERE email = ? UNION SELECT email FROM society_members WHERE email = ?");
    $stmt->bind_param("sss", $data['email'], $data['email'], $data['email']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    $stmt->close();
    
    $stmt = $conn->prepare("SELECT registration_number FROM presidents WHERE registration_number = ? UNION SELECT registration_number FROM students WHERE registration_number = ? UNION SELECT registration_number FROM society_members WHERE registration_number = ?");
    $stmt->bind_param("sss", $data['registration_number'], $data['registration_number'], $data['registration_number']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Registration number already registered";
    }
    $stmt->close();
    
    // Validate student card
    if (!isset($files['student_card']) || $files['student_card']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Student card image is required";
    } else {
        $fileInfo = $files['student_card'];
        if ($fileInfo['size'] > MAX_FILE_SIZE) {
            $errors[] = "Student card file size exceeds 5MB";
        }
        if (!in_array($fileInfo['type'], ALLOWED_IMAGE_TYPES)) {
            $errors[] = "Student card must be an image";
        }
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    $passwordHash = hashPassword($data['password']);
    $tempPath = '/uploads/verification/temp/student_card.jpg';
    
    $stmt = $conn->prepare("INSERT INTO students (name, email, password_hash, registration_number, phone_number, student_card_path) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $data['name'], $data['email'], $passwordHash, $data['registration_number'], $data['phone_number'], $tempPath);
    
    if ($stmt->execute()) {
        $studentId = $conn->insert_id;
        
        $uploadDir = UPLOAD_VERIFICATION_DIR . $studentId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($files['student_card']['name'], PATHINFO_EXTENSION);
        $fileName = 'student_card.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        $dbPath = '/uploads/verification/' . $studentId . '/' . $fileName;
        
        if (move_uploaded_file($files['student_card']['tmp_name'], $filePath)) {
            $updateStmt = $conn->prepare("UPDATE students SET student_card_path = ? WHERE student_id = ?");
            $updateStmt->bind_param("si", $dbPath, $studentId);
            $updateStmt->execute();
            $updateStmt->close();
            
            logActivity('student', $studentId, 'signup');
            
            $stmt->close();
            return ['success' => true, 'message' => 'Signup successful! You can now login.'];
        } else {
            $stmt->close();
            return ['success' => false, 'errors' => ['Failed to upload student card']];
        }
    } else {
        $stmt->close();
        return ['success' => false, 'errors' => ['Database error occurred']];
    }
}

/**
 * Logout function
 */
function logout() {
    if (isset($_SESSION['user_type']) && isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_type'], $_SESSION['user_id'], 'logout');
    }
    
    session_unset();
    session_destroy();
    redirectTo('login.php');
}

/**
 * Change Password
 */
function changePassword($userType, $userId, $currentPassword, $newPassword, $confirmPassword) {
    $conn = getDBConnection();
    $errors = [];
    
    if (strlen($newPassword) < 8) {
        $errors[] = "New password must be at least 8 characters";
    }
    
    if ($newPassword !== $confirmPassword) {
        $errors[] = "New passwords do not match";
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    // Get current password hash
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
            return ['success' => false, 'errors' => ['Invalid user type']];
    }
    
    $stmt = $conn->prepare("SELECT password_hash FROM $table WHERE $idColumn = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        return ['success' => false, 'errors' => ['User not found']];
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!verifyPassword($currentPassword, $user['password_hash'])) {
        return ['success' => false, 'errors' => ['Current password is incorrect']];
    }
    
    $newPasswordHash = hashPassword($newPassword);
    
    $stmt = $conn->prepare("UPDATE $table SET password_hash = ? WHERE $idColumn = ?");
    $stmt->bind_param("si", $newPasswordHash, $userId);
    
    if ($stmt->execute()) {
        logActivity($userType, $userId, 'password_changed');
        $stmt->close();
        return ['success' => true, 'message' => 'Password changed successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'errors' => ['Failed to update password']];
    }
}
?>