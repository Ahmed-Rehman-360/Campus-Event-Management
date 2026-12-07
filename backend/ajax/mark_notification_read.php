<?php
/**
 * AJAX Handler - Mark Notification as Read
 * Backend AJAX Handler
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get JSON data from request
$data = json_decode(file_get_contents('php://input'), true);
$notification_id = isset($data['notification_id']) ? (int)$data['notification_id'] : null;

if (!$notification_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
    exit;
}

$user_type = getUserType();
$user_id = getUserId();
$conn = getDBConnection();

// Verify notification belongs to user and mark as read
$stmt = $conn->prepare("
    UPDATE notifications 
    SET is_read = TRUE 
    WHERE notification_id = ? AND user_type = ? AND user_id = ?
");
$stmt->bind_param("isi", $notification_id, $user_type, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $stmt->close();
    echo json_encode([
        'success' => true,
        'message' => 'Notification marked as read'
    ]);
} else {
    $stmt->close();
    echo json_encode([
        'success' => false,
        'error' => 'Failed to update notification or notification not found'
    ]);
}
?>