<?php
/**
 * AJAX Handler for Getting Notifications
 */
define('ACCESS_ALLOWED', true);
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_type = getUserType();
$user_id = getUserId();
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_type = ? AND user_id = ? 
    ORDER BY created_at DESC 
    LIMIT ?
");
$stmt->bind_param("sii", $user_type, $user_id, $limit);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();

echo json_encode([
    'success' => true,
    'notifications' => $notifications
]);
?>

<?php
// ajax/mark_notification_read.php
define('ACCESS_ALLOWED', true);
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$notification_id = $data['notification_id'] ?? null;

if (!$notification_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
    exit;
}

$user_type = getUserType();
$user_id = getUserId();
$conn = getDBConnection();

// Verify notification belongs to user
$stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_type = ? AND user_id = ?");
$stmt->bind_param("isi", $notification_id, $user_type, $user_id);

if ($stmt->execute()) {
    $stmt->close();
    echo json_encode(['success' => true]);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'error' => 'Failed to update notification']);
}
?>

<?php
// ajax/get_unread_count.php
define('ACCESS_ALLOWED', true);
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_type = getUserType();
$user_id = getUserId();
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_type = ? AND user_id = ? AND is_read = FALSE");
$stmt->bind_param("si", $user_type, $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode([
    'success' => true,
    'count' => (int)$result['count']
]);
?>