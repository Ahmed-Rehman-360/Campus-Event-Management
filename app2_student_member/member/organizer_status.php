<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

requireLogin();
checkUserType(['member']);

$member_id = getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $organizer_id = (int)$_POST['organizer_id'];
    $status = $_POST['status'];
    
    $result = updateOrganizerStatus($member_id, $organizer_id, $status);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['error'];
    }
    
    redirectTo(getAppPath('organizer_status.php'));
}

// Get all organizer assignments
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT eo.*, e.title, e.event_date, e.event_time, e.venue, e.event_type, p.society_name
    FROM event_organizers eo
    JOIN events e ON eo.event_id = e.event_id
    JOIN presidents p ON e.president_id = p.president_id
    WHERE eo.member_id = ?
    ORDER BY e.event_date DESC
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$organizers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Organizer Status';
$show_sidebar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title"><i class="fas fa-user-tie me-2"></i>Organizer Assignments</h1>
            <p class="text-muted">Manage your event organizer roles</p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('my_duties.php?tab=organizer') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Duties
            </a>
        </div>
    </div>
</div>

<?php if (empty($organizers)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-user-tie fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No organizer roles assigned</h5>
            <p class="text-muted">You haven't been assigned as an organizer for any events yet</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($organizers as $org): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-secondary"><?= htmlspecialchars($org['event_type']) ?></span>
                            <?php
                            $statusColors = ['pending' => 'warning', 'accepted' => 'success', 'withdrawn' => 'danger'];
                            $color = $statusColors[$org['status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $color ?>"><?= ucfirst($org['status']) ?></span>
                        </div>
                        
                        <h5 class="card-title"><?= htmlspecialchars($org['title']) ?></h5>
                        
                        <p class="card-text text-muted mb-2">
                            <i class="fas fa-building me-1"></i><?= htmlspecialchars($org['society_name']) ?>
                        </p>
                        
                        <p class="card-text mb-2">
                            <strong>Role:</strong> <?= htmlspecialchars($org['role']) ?>
                        </p>
                        
                        <hr>
                        
                        <p class="card-text">
                            <small>
                                <i class="fas fa-calendar me-1"></i><?= formatDate($org['event_date']) ?><br>
                                <i class="fas fa-clock me-1"></i><?= formatTime($org['event_time']) ?><br>
                                <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($org['venue']) ?>
                            </small>
                        </p>
                        
                        <?php if ($org['assigned_at']): ?>
                            <p class="card-text">
                                <small class="text-muted">
                                    Assigned: <?= formatDateTime($org['assigned_at']) ?>
                                </small>
                            </p>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2 mt-3">
                            <?php if ($org['status'] === 'pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="organizer_id" value="<?= $org['organizer_id'] ?>">
                                    <input type="hidden" name="status" value="accepted">
                                    <button type="submit" name="update_status" class="btn btn-success w-100 mb-2">
                                        <i class="fas fa-check me-2"></i>Accept Role
                                    </button>
                                </form>
                                <form method="POST">
                                    <input type="hidden" name="organizer_id" value="<?= $org['organizer_id'] ?>">
                                    <input type="hidden" name="status" value="withdrawn">
                                    <button type="submit" name="update_status" class="btn btn-danger w-100">
                                        <i class="fas fa-times me-2"></i>Decline Role
                                    </button>
                                </form>
                            <?php elseif ($org['status'] === 'accepted'): ?>
                                <a href="<?= getAppPath('event_details.php?id=' . $org['event_id']) ?>" class="btn btn-primary w-100 mb-2">
                                    <i class="fas fa-eye me-2"></i>View Event
                                </a>
                                <form method="POST">
                                    <input type="hidden" name="organizer_id" value="<?= $org['organizer_id'] ?>">
                                    <input type="hidden" name="status" value="withdrawn">
                                    <button type="submit" name="update_status" class="btn btn-outline-danger w-100" onclick="return confirm('Are you sure you want to withdraw from this organizer role?')">
                                        <i class="fas fa-user-times me-2"></i>Withdraw
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="<?= getAppPath('event_details.php?id=' . $org['event_id']) ?>" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-eye me-2"></i>View Event
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>