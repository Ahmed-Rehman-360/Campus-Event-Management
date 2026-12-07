<?php
/**
 * President - Manage Duties
 * View all assigned duties and their status
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();

// Get all events with duties
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT DISTINCT e.event_id, e.title, e.event_date, e.event_time, e.venue,
    (SELECT COUNT(*) FROM event_duties WHERE event_id = e.event_id) as total_duties,
    (SELECT COUNT(*) FROM event_duties WHERE event_id = e.event_id AND status = 'accepted') as accepted_duties,
    (SELECT COUNT(*) FROM event_duties WHERE event_id = e.event_id AND status = 'pending') as pending_duties
    FROM events e
    WHERE e.president_id = ? AND e.approval_status = 'approved'
    ORDER BY e.event_date DESC
");
$stmt->bind_param("i", $president_id);
$stmt->execute();
$events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Page configuration
$page_title = 'Duty Management';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-tasks me-2"></i>Duty Management
            </h1>
            <p class="text-muted">Assign and manage event duties</p>
        </div>
    </div>
</div>

<!-- Events with Duties -->
<?php if (empty($events)): ?>
    <div class="card">
        <div class="card-body">
            <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No approved events yet</h5>
                <p class="text-muted">Create and get events approved to assign duties</p>
                <a href="<?= getAppPath('/president/create_event.php') ?>" class="btn btn-primary mt-2">
                    <i class="fas fa-plus-circle me-2"></i>Create Event
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($events as $event): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($event['title']) ?></h5>
                        
                        <p class="card-text">
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i><?= formatDate($event['event_date']) ?><br>
                                <i class="fas fa-clock me-1"></i><?= formatTime($event['event_time']) ?><br>
                                <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($event['venue']) ?>
                            </small>
                        </p>
                        
                        <hr>
                        
                        <div class="duty-stats mb-3">
                            <div class="row text-center">
                                <div class="col-4">
                                    <h4 class="text-primary mb-0"><?= $event['total_duties'] ?></h4>
                                    <small class="text-muted">Total</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-success mb-0"><?= $event['accepted_duties'] ?></h4>
                                    <small class="text-muted">Accepted</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-warning mb-0"><?= $event['pending_duties'] ?></h4>
                                    <small class="text-muted">Pending</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
<a href="<?= getAppPath('president/assign_duty.php?event_id=' . $event['event_id']) ?>"

                               class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>Assign Duties
                            </a>
                            <?php if ($event['total_duties'] > 0): ?>
                                <button class="btn btn-outline-info" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#viewDutiesModal<?= $event['event_id'] ?>">
                                    <i class="fas fa-eye me-1"></i>View Duties
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- View Duties Modal -->
            <?php if ($event['total_duties'] > 0): ?>
                <?php
                $dutiesResult = getEventDuties($event['event_id'], $president_id);
                $duties = $dutiesResult['success'] ? $dutiesResult['duties'] : [];
                ?>
                <div class="modal fade" id="viewDutiesModal<?= $event['event_id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Duties - <?= htmlspecialchars($event['title']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Member</th>
                                                <th>Designation</th>
                                                <th>Duty</th>
                                                <th>Time</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($duties as $duty): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($duty['member_name']) ?></td>
                                                    <td>
                                                        <span class="badge bg-info">
                                                            <?= htmlspecialchars($duty['designation_name']) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= htmlspecialchars($duty['duty_description']) ?></td>
                                                    <td>
                                                        <small>
                                                            <?= formatTime(date('H:i:s', strtotime($duty['duty_start_time']))) ?><br>
                                                            to<br>
                                                            <?= formatTime(date('H:i:s', strtotime($duty['duty_end_time']))) ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusColors = [
                                                            'pending' => 'warning',
                                                            'accepted' => 'success',
                                                            'withdrawn' => 'danger',
                                                            'needs_review' => 'info'
                                                        ];
                                                        $color = $statusColors[$duty['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?= $color ?>">
                                                            <?= ucfirst($duty['status']) ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>