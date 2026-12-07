<?php
/**
 * Shared - Notifications
 * View all user notifications
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin', 'president']);

$user_type = getUserType();
$user_id = getUserId();

// Mark as read if requested
if (isset($_GET['mark_read']) && $_GET['mark_read']) {
    $notification_id = (int)$_GET['mark_read'];
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_type = ? AND user_id = ?");
    $stmt->bind_param("isi", $notification_id, $user_type, $user_id);
    $stmt->execute();
    $stmt->close();
    redirectTo(getAppPath('shared/notifications.php'));
}

// Mark all as read
if (isset($_POST['mark_all_read'])) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE user_type = ? AND user_id = ?");
    $stmt->bind_param("si", $user_type, $user_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success_message'] = 'All notifications marked as read';
    redirectTo(getAppPath('shared/notifications.php'));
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

// Count unread
$unread_count = 0;
foreach ($notifications as $notif) {
    if (!$notif['is_read']) $unread_count++;
}

// Page configuration
$page_title = 'Notifications';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-bell me-2"></i>Notifications
            </h1>
            <p class="text-muted">View all your notifications</p>
        </div>
        <div class="col-md-6 text-md-end">
            <?php if ($unread_count > 0): ?>
                <span class="badge bg-danger fs-6 px-3 py-2 me-2">
                    <?= $unread_count ?> Unread
                </span>
                <form method="POST" class="d-inline">
                    <button type="submit" name="mark_all_read" class="btn btn-outline-primary">
                        <i class="fas fa-check-double me-1"></i>Mark All Read
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Notifications List -->
<div class="card">
    <div class="card-body">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No notifications</h5>
                <p class="text-muted">You're all caught up!</p>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $notification): ?>
                    <div class="list-group-item notification-item <?= !$notification['is_read'] ? 'unread' : '' ?>">
                        <div class="d-flex align-items-start">
                            <div class="notification-icon me-3">
                                <?php
                                $title_lower = strtolower($notification['title']);
                                $icon = 'bell';
                                $icon_color = 'primary';
                                
                                if (strpos($title_lower, 'event') !== false) {
                                    $icon = 'calendar-alt';
                                    $icon_color = 'info';
                                } elseif (strpos($title_lower, 'approved') !== false) {
                                    $icon = 'check-circle';
                                    $icon_color = 'success';
                                } elseif (strpos($title_lower, 'rejected') !== false) {
                                    $icon = 'times-circle';
                                    $icon_color = 'danger';
                                } elseif (strpos($title_lower, 'duty') !== false) {
                                    $icon = 'tasks';
                                    $icon_color = 'warning';
                                } elseif (strpos($title_lower, 'member') !== false || strpos($title_lower, 'president') !== false) {
                                    $icon = 'user';
                                    $icon_color = 'info';
                                } elseif (strpos($title_lower, 'winner') !== false) {
                                    $icon = 'trophy';
                                    $icon_color = 'warning';
                                }
                                ?>
                                <div class="icon-circle bg-<?= $icon_color ?>">
                                    <i class="fas fa-<?= $icon ?>"></i>
                                </div>
                            </div>
                            
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <h6 class="mb-0 <?= !$notification['is_read'] ? 'fw-bold' : '' ?>">
                                        <?= htmlspecialchars($notification['title']) ?>
                                    </h6>
                                    <?php if (!$notification['is_read']): ?>
                                        <span class="badge bg-primary">New</span>
                                    <?php endif; ?>
                                </div>
                                
                                <p class="mb-2 text-muted">
                                    <?= nl2br(htmlspecialchars($notification['message'])) ?>
                                </p>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= formatDateTime($notification['created_at']) ?>
                                    </small>
                                    
                                    <div>
                                        <?php if (!$notification['is_read']): ?>
                                            <a href="?mark_read=<?= $notification['notification_id'] ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-check me-1"></i>Mark as Read
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($notification['related_entity_type'] && $notification['related_entity_id']): ?>
                                            <?php
                                            $link = '#';
                                            if ($notification['related_entity_type'] === 'event') {
                                                if ($user_type === 'admin') {
                                                    $link = getAppPath('admin/event_details.php?id=' . $notification['related_entity_id']);
                                                } else {
                                                    $link = getAppPath('president/event_details.php?id=' . $notification['related_entity_id']);
                                                }
                                            } elseif ($notification['related_entity_type'] === 'president' && $user_type === 'admin') {
                                                $link = getAppPath('admin/pending_approvals.php?tab=presidents');
                                            } elseif ($notification['related_entity_type'] === 'member') {
                                                $link = getAppPath('president/pending_members.php');
                                            }
                                            ?>
                                            <a href="<?= $link ?>" class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-external-link-alt me-1"></i>View
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.notification-item {
    padding: 1.25rem;
    border-bottom: 1px solid var(--border-color);
    transition: background-color 0.2s ease;
}

.notification-item:hover {
    background-color: var(--light-bg);
}

.notification-item.unread {
    background-color: rgba(37, 99, 235, 0.05);
    border-left: 4px solid var(--primary-color);
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-icon {
    min-width: 50px;
}

.icon-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.25rem;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>