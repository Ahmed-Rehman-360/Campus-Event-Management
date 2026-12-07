<?php
/**
 * Pending Approvals - Admin Only
 * Approve/Reject Events and President Signups
 */

define('ACCESS_ALLOWED', true);
require_once '../config_app.php';

// Security check
requireLogin();
checkUserType(['admin']);

$admin_id = getUserId();

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_event'])) {
        $event_id = (int)$_POST['event_id'];
        $result = approveEvent($event_id, $admin_id);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
        redirectTo('pending_approvals.php');
    }
    
    if (isset($_POST['reject_event'])) {
        $event_id = (int)$_POST['event_id'];
        $reason = sanitizeInput($_POST['rejection_reason']);
        $result = rejectEvent($event_id, $admin_id, $reason);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
        redirectTo('pending_approvals.php');
    }
    
    if (isset($_POST['approve_president'])) {
        $president_id = (int)$_POST['president_id'];
        $result = approvePresident($admin_id, $president_id);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
        redirectTo('pending_approvals.php?tab=presidents');
    }
    
    if (isset($_POST['reject_president'])) {
        $president_id = (int)$_POST['president_id'];
        $reason = sanitizeInput($_POST['rejection_reason']);
        $result = rejectPresident($admin_id, $president_id, $reason);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
        redirectTo('pending_approvals.php?tab=presidents');
    }
}

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'events';

// Get pending events
$conn = getDBConnection();
$pending_events_stmt = $conn->query("
    SELECT e.*, p.name as president_name, p.society_name
    FROM events e
    JOIN presidents p ON e.president_id = p.president_id
    WHERE e.approval_status = 'waiting_approval'
    ORDER BY e.created_at DESC
");
$pending_events = $pending_events_stmt->fetch_all(MYSQLI_ASSOC);

// Get pending presidents
$pending_presidents = getPendingPresidentSignups();

// Page configuration
$page_title = 'Pending Approvals';
$show_sidebar = true;

include '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <h1 class="page-title">
        <i class="fas fa-clock me-2"></i>Pending Approvals
    </h1>
    <p class="text-muted">Review and approve pending events and president signups</p>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'events' ? 'active' : '' ?>" 
           href="?tab=events">
            <i class="fas fa-calendar-alt me-2"></i>
            Pending Events
            <?php if (count($pending_events) > 0): ?>
                <span class="badge bg-warning ms-2"><?= count($pending_events) ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'presidents' ? 'active' : '' ?>" 
           href="?tab=presidents">
            <i class="fas fa-user-tie me-2"></i>
            Pending Presidents
            <?php if (count($pending_presidents) > 0): ?>
                <span class="badge bg-info ms-2"><?= count($pending_presidents) ?></span>
            <?php endif; ?>
        </a>
    </li>
</ul>

<?php if ($active_tab === 'events'): ?>
    <!-- Pending Events Tab -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($pending_events)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                    <h5 class="text-muted">No pending events</h5>
                    <p class="text-muted">All events have been reviewed!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Event Details</th>
                                <th>Society</th>
                                <th>Type</th>
                                <th>Date & Time</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_events as $event): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($event['poster_image_path'])): ?>
                                                <img src="<?= htmlspecialchars($event['poster_image_path']) ?>" 
                                                     alt="Poster" 
                                                     class="rounded me-3" 
                                                     style="width: 60px; height: 60px; object-fit: cover;">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= htmlspecialchars($event['title']) ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?= htmlspecialchars($event['venue']) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($event['society_name']) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($event['president_name']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= htmlspecialchars($event['event_type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            <i class="fas fa-calendar me-1"></i><?= formatDate($event['event_date']) ?>
                                            <br>
                                            <i class="fas fa-clock me-1"></i><?= formatTime($event['event_time']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?= formatDateTime($event['created_at']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <button type="button" 
                                                class="btn btn-sm btn-info mb-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#eventDetailModal<?= $event['event_id'] ?>">
                                            <i class="fas fa-eye me-1"></i>View
                                        </button>
                                        <br>
                                        <button type="button" 
                                                class="btn btn-sm btn-success me-1" 
                                                onclick="approveEvent(<?= $event['event_id'] ?>)">
                                            <i class="fas fa-check me-1"></i>Approve
                                        </button>
                                        <button type="button" 
                                                class="btn btn-sm btn-danger" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#rejectEventModal<?= $event['event_id'] ?>">
                                            <i class="fas fa-times me-1"></i>Reject
                                        </button>
                                    </td>
                                </tr>
                                
                                <!-- Event Detail Modal -->
                                <div class="modal fade" id="eventDetailModal<?= $event['event_id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= htmlspecialchars($event['title']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <?php if (!empty($event['poster_image_path'])): ?>
                                                    <img src="<?= htmlspecialchars($event['poster_image_path']) ?>" 
                                                         alt="Event Poster" 
                                                         class="img-fluid rounded mb-3">
                                                <?php endif; ?>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <strong>Society:</strong> <?= htmlspecialchars($event['society_name']) ?>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong>Type:</strong> <?= htmlspecialchars($event['event_type']) ?>
                                                    </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <strong>Date:</strong> <?= formatDate($event['event_date']) ?>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong>Time:</strong> <?= formatTime($event['event_time']) ?>
                                                    </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <strong>Venue:</strong> <?= htmlspecialchars($event['venue']) ?>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong>Host:</strong> <?= htmlspecialchars($event['host_name']) ?>
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <strong>Description:</strong>
                                                    <p><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                                                </div>
                                                
                                                <?php if ($event['event_type'] === 'Game'): ?>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <strong>Number of Teams:</strong> <?= $event['number_of_teams'] ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Team Size:</strong> <?= $event['team_size'] ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <button type="button" class="btn btn-success" onclick="approveEvent(<?= $event['event_id'] ?>)">
                                                    <i class="fas fa-check me-1"></i>Approve Event
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Reject Event Modal -->
                                <div class="modal fade" id="rejectEventModal<?= $event['event_id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Event</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to reject "<strong><?= htmlspecialchars($event['title']) ?></strong>"?</p>
                                                    <div class="mb-3">
                                                        <label class="form-label">Reason for Rejection *</label>
                                                        <textarea class="form-control" 
                                                                  name="rejection_reason" 
                                                                  rows="3" 
                                                                  required 
                                                                  placeholder="Provide a reason..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <input type="hidden" name="event_id" value="<?= $event['event_id'] ?>">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="reject_event" class="btn btn-danger">
                                                        <i class="fas fa-times me-1"></i>Reject Event
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>
    <!-- Pending Presidents Tab -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($pending_presidents)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                    <h5 class="text-muted">No pending president signups</h5>
                    <p class="text-muted">All signups have been reviewed!</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($pending_presidents as $president): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1"><?= htmlspecialchars($president['name']) ?></h5>
                                            <p class="text-muted mb-0">
                                                <i class="fas fa-building me-1"></i>
                                                <?= htmlspecialchars($president['society_name']) ?>
                                            </p>
                                        </div>
                                        <span class="badge bg-warning">Pending</span>
                                    </div>
                                    
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-envelope me-1"></i>
                                            <?= htmlspecialchars($president['email']) ?>
                                        </small>
                                    </div>
                                    
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-id-card me-1"></i>
                                            <?= htmlspecialchars($president['registration_number']) ?>
                                        </small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-phone me-1"></i>
                                            <?= htmlspecialchars($president['phone_number']) ?>
                                        </small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            Submitted: <?= formatDateTime($president['created_at']) ?>
                                        </small>
                                    </div>
                                    
                                    <?php if (!empty($president['society_card_path'])): ?>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-info mb-2 w-100" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewCardModal<?= $president['president_id'] ?>">
                                            <i class="fas fa-id-badge me-1"></i>View Society Card
                                        </button>
                                    <?php endif; ?>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="button" 
                                                class="btn btn-success" 
                                                onclick="approvePresident(<?= $president['president_id'] ?>)">
                                            <i class="fas fa-check me-1"></i>Approve
                                        </button>
                                        <button type="button" 
                                                class="btn btn-danger" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#rejectPresidentModal<?= $president['president_id'] ?>">
                                            <i class="fas fa-times me-1"></i>Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- View Society Card Modal -->
                        <div class="modal fade" id="viewCardModal<?= $president['president_id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Society Card - <?= htmlspecialchars($president['society_name']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="<?= htmlspecialchars($president['society_card_path']) ?>" 
                                             alt="Society Card" 
                                             class="img-fluid rounded">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Reject President Modal -->
                        <div class="modal fade" id="rejectPresidentModal<?= $president['president_id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Reject President Signup</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Reject signup for "<strong><?= htmlspecialchars($president['name']) ?></strong>"?</p>
                                            <div class="mb-3">
                                                <label class="form-label">Reason for Rejection</label>
                                                <textarea class="form-control" 
                                                          name="rejection_reason" 
                                                          rows="3" 
                                                          placeholder="Optional reason..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <input type="hidden" name="president_id" value="<?= $president['president_id'] ?>">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="reject_president" class="btn btn-danger">
                                                <i class="fas fa-times me-1"></i>Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Hidden forms for approval -->
<form id="approveEventForm" method="POST" style="display: none;">
    <input type="hidden" name="event_id" id="approveEventId">
    <input type="hidden" name="approve_event" value="1">
</form>

<form id="approvePresidentForm" method="POST" style="display: none;">
    <input type="hidden" name="president_id" id="approvePresidentId">
    <input type="hidden" name="approve_president" value="1">
</form>

<script>
function approveEvent(eventId) {
    if (confirm('Are you sure you want to approve this event?')) {
        document.getElementById('approveEventId').value = eventId;
        document.getElementById('approveEventForm').submit();
    }
}

function approvePresident(presidentId) {
    if (confirm('Are you sure you want to approve this president signup?')) {
        document.getElementById('approvePresidentId').value = presidentId;
        document.getElementById('approvePresidentForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>