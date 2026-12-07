<?php
/**
 * Admin - Event Details
 * View complete event information
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin']);

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$event_id) {
    $_SESSION['error_message'] = 'Invalid event ID';
    redirectTo('/campus_event_management/app1_admin_president/admin/events.php');
}

// Get event details
$event = getEventDetails($event_id);

if (!$event) {
    $_SESSION['error_message'] = 'Event not found';
    redirectTo('/campus_event_management/app1_admin_president/admin/events.php');
}

// Get enrolled students
$enrolled = getEventEnrolledStudents($event_id, $event['president_id']);

// Page configuration
$page_title = 'Event Details - ' . $event['title'];
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-calendar-alt me-2"></i>Event Details
            </h1>
            <p class="text-muted"><?= htmlspecialchars($event['society_name']) ?></p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="/campus_event_management/app1_admin_president/admin/events.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Events
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Event Information -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <?php if (!empty($event['poster_image_path'])): ?>
                    <img src="<?= htmlspecialchars($event['poster_image_path']) ?>" 
                         alt="Event Poster" 
                         class="img-fluid rounded mb-4">
                <?php endif; ?>
                
                <h2 class="mb-3"><?= htmlspecialchars($event['title']) ?></h2>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-2">
                            <strong><i class="fas fa-building me-2"></i>Society:</strong>
                            <?= htmlspecialchars($event['society_name']) ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-user-tie me-2"></i>President:</strong>
                            <?= htmlspecialchars($event['president_name']) ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-tag me-2"></i>Type:</strong>
                            <span class="badge bg-secondary"><?= htmlspecialchars($event['event_type']) ?></span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2">
                            <strong><i class="fas fa-calendar me-2"></i>Date:</strong>
                            <?= formatDate($event['event_date']) ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-clock me-2"></i>Time:</strong>
                            <?= formatTime($event['event_time']) ?> - <?= formatTime($event['event_end_time']) ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-map-marker-alt me-2"></i>Venue:</strong>
                            <?= htmlspecialchars($event['venue']) ?>
                        </p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <p class="mb-2">
                        <strong><i class="fas fa-user me-2"></i>Host:</strong>
                        <?= htmlspecialchars($event['host_name']) ?>
                    </p>
                </div>
                
                <div class="mb-3">
                    <strong>Description:</strong>
                    <p class="mt-2"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                </div>
                
                <?php if ($event['event_type'] === 'Game'): ?>
                    <div class="alert alert-info">
                        <strong><i class="fas fa-trophy me-2"></i>Game Details:</strong>
                        <p class="mb-0 mt-2">
                            <strong>Teams:</strong> <?= $event['number_of_teams'] ?> teams<br>
                            <strong>Team Size:</strong> <?= $event['team_size'] ?> players per team
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Enrolled Students/Teams -->
        <?php if ($enrolled['success']): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-users me-2"></i>
                        <?= $enrolled['type'] === 'game' ? 'Teams & Participants' : 'Registered Students' ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($enrolled['type'] === 'game'): ?>
                        <!-- Game Teams -->
                        <?php foreach ($enrolled['teams'] as $team): ?>
                            <div class="mb-4">
                                <h6 class="text-primary">
                                    <?= htmlspecialchars($team['team_name']) ?>
                                    <span class="badge bg-secondary ms-2">
                                        <?= $team['current_size'] ?>/<?= $team['max_size'] ?> members
                                    </span>
                                </h6>
                                <?php if (!empty($team['members'])): ?>
                                    <ul class="list-group">
                                        <?php foreach ($team['members'] as $member): ?>
                                            <li class="list-group-item">
                                                <strong><?= htmlspecialchars($member['name']) ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars($member['email']) ?> | 
                                                    <?= htmlspecialchars($member['registration_number']) ?>
                                                </small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted">No members yet</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Regular Registrations -->
                        <?php if (!empty($enrolled['students'])): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Registration No.</th>
                                            <th>Phone</th>
                                            <th>Registered At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($enrolled['students'] as $student): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($student['name']) ?></td>
                                                <td><?= htmlspecialchars($student['email']) ?></td>
                                                <td><?= htmlspecialchars($student['registration_number']) ?></td>
                                                <td><?= htmlspecialchars($student['phone_number']) ?></td>
                                                <td><?= formatDateTime($student['registered_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No registrations yet</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Status Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Event Status</h5>
            </div>
            <div class="card-body">
                <?php
                $statusColors = [
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'waiting_approval' => 'warning',
                    'draft' => 'secondary'
                ];
                $statusIcons = [
                    'approved' => 'check-circle',
                    'rejected' => 'times-circle',
                    'waiting_approval' => 'clock',
                    'draft' => 'edit'
                ];
                $color = $statusColors[$event['approval_status']] ?? 'secondary';
                $icon = $statusIcons[$event['approval_status']] ?? 'question-circle';
                ?>
                <div class="text-center">
                    <i class="fas fa-<?= $icon ?> fa-3x text-<?= $color ?> mb-3"></i>
                    <h4 class="text-<?= $color ?>">
                        <?= ucfirst(str_replace('_', ' ', $event['approval_status'])) ?>
                    </h4>
                </div>
                
                <?php if ($event['approval_status'] === 'rejected' && !empty($event['rejection_reason'])): ?>
                    <div class="alert alert-danger mt-3">
                        <strong>Rejection Reason:</strong>
                        <p class="mb-0 mt-2"><?= nl2br(htmlspecialchars($event['rejection_reason'])) ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="d-grid gap-2 mt-3">
                    <?php if ($event['approval_status'] === 'waiting_approval'): ?>
                        <button onclick="approveEvent(<?= $event_id ?>)" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Approve Event
                        </button>
                        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="fas fa-times me-2"></i>Reject Event
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Organizers -->
        <?php if (!empty($event['organizers'])): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Event Organizers</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($event['organizers'] as $organizer): ?>
                            <li class="list-group-item px-0">
                                <strong><?= htmlspecialchars($organizer['member_name']) ?></strong>
                                <br>
                                <small class="text-muted">
                                    <?= htmlspecialchars($organizer['designation_name']) ?>
                                </small>
                                <br>
                                <span class="badge bg-<?= $organizer['status'] === 'accepted' ? 'success' : 'warning' ?> mt-1">
                                    <?= ucfirst($organizer['status']) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="/campus_event_management/app1_admin_president/admin/pending_approvals.php">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to reject this event?</p>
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
                    <input type="hidden" name="event_id" value="<?= $event_id ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="reject_event" class="btn btn-danger">
                        <i class="fas fa-times me-1"></i>Reject Event
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden form for approval -->
<form id="approveEventForm" method="POST" action="/campus_event_management/app1_admin_president/admin/pending_approvals.php" style="display: none;">
    <input type="hidden" name="event_id" id="approveEventId" value="<?= $event_id ?>">
    <input type="hidden" name="approve_event" value="1">
</form>

<script>
function approveEvent(eventId) {
    if (confirm('Are you sure you want to approve this event?')) {
        document.getElementById('approveEventId').value = eventId;
        document.getElementById('approveEventForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>