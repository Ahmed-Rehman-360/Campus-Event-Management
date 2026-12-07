<?php
/**
 * AJAX Handler - Get Unread Notification Count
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

$user_type = getUserType();
$user_id = getUserId();
$conn = getDBConnection();

// Get count of unread notifications
$stmt = $conn->prepare("
    SELECT COUNT(*) as unread_count 
    FROM notifications 
    WHERE user_type = ? AND user_id = ? AND is_read = FALSE
");
$stmt->bind_param("si", $user_type, $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode([
    'success' => true,
    'count' => (int)$result['unread_count']
]);
?>