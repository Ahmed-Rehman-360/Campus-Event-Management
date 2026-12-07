<?php
define('ACCESS_ALLOWED', true);

$is_app1 = strpos($_SERVER['SCRIPT_FILENAME'], 'app1_admin_president') !== false;
$is_app2 = strpos($_SERVER['SCRIPT_FILENAME'], 'app2_student_member') !== false;

if ($is_app1) {
    require_once __DIR__ . '/../app1_admin_president/config_app.php';
} elseif ($is_app2) {
    require_once dirname(__DIR__) . '/config_app.php';
}

requireLogin();

$user_type = getUserType();
$user_id = getUserId();

// Mark as read if clicked
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $nid = (int)$_GET['id'];
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_type = ? AND user_id = ?");
    $stmt->bind_param("isi", $nid, $user_type, $user_id);
    $stmt->execute();
    $stmt->close();
}

// Get all notifications
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_type = ? AND user_id = ? 
    ORDER BY created_at DESC
");
$stmt->bind_param("si", $user_type, $user_id);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Notifications';
$show_sidebar = true;

if ($is_app1) {
    include __DIR__ . '/../app1_admin_president/includes/header.php';
} else {
    include __DIR__ . '/../includes/header.php'; }
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-bell me-2"></i>Notifications</h1>
    <p class="text-muted">View all your notifications</p>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No notifications</h5>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $notif): ?>
                    <div class="list-group-item <?= $notif['is_read'] ? '' : 'bg-light' ?>">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?= htmlspecialchars($notif['title']) ?></h6>
                            <small class="text-muted"><?= formatDateTime($notif['created_at']) ?></small>
                        </div>
                        <p class="mb-1"><?= nl2br(htmlspecialchars($notif['message'])) ?></p>
                        <?php if (!$notif['is_read']): ?>
                            <a href="?mark_read=1&id=<?= $notif['notification_id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-check me-1"></i>Mark as Read
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
if ($is_app1) {
    include __DIR__ . '/../app1_admin_president/includes/footer.php';
} else {
    include __DIR__ . '/../includes/footer.php';
}
?>