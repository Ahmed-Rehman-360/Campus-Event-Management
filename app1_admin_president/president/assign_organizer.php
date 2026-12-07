<?php
/**
 * President - Assign Organizer
 * Assign society members as event organizers
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

if (!$event_id) {
    $_SESSION['error_message'] = 'Invalid event ID';
    redirectTo(getAppPath('/campus_event_management/app1_admin_president/president/events.php'));
}

// Get event details
$event = getEventDetails($event_id);

if (!$event || $event['president_id'] != $president_id) {
    $_SESSION['error_message'] = 'Event not found or unauthorized';
    redirectTo(getAppPath('/campus_event_management/app1_admin_president/president/events.php'));
}

$errors = [];

// Handle organizer assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_organizer'])) {
    $member_id = (int)$_POST['member_id'];
    $role = sanitizeInput($_POST['role']);
    
    $result = assignOrganizer($president_id, $event_id, $member_id, $role);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        redirectTo(getAppPath('/campus_event_management/app1_admin_president/president/assign_organizer.php?event_id=' . $event_id));
    } else {
        $errors = [$result['error']];
    }
}

// Get society members
$members = getSocietyMembers($president_id, ['status' => 'approved']);

// Get existing organizers
$existing_organizers = $event['organizers'] ?? [];

// Page configuration
$page_title = 'Assign Organizers';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-user-tie me-2"></i>Assign Organizers
            </h1>
            <p class="text-muted"><?= htmlspecialchars($event['title']) ?></p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('/campus_event_management/app1_admin_president/president/event_details.php?id=' . $event_id) ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Event
            </a>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <strong><i class="fas fa-exclamation-circle me-2"></i>Error:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <!-- Assign Organizer Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Assign New Organizer</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="member_id" class="form-label required">Select Member</label>
                        <select class="form-select" id="member_id" name="member_id" required>
                            <option value="">Choose a member...</option>
                            <?php foreach ($members as $member): ?>
                                <?php
                                // Check if already assigned
                                $already_assigned = false;
                                foreach ($existing_organizers as $org) {
                                    if ($org['member_id'] == $member['member_id']) {
                                        $already_assigned = true;
                                        break;
                                    }
                                }
                                ?>
                                <option value="<?= $member['member_id'] ?>" <?= $already_assigned ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($member['name']) ?> 
                                    (<?= htmlspecialchars($member['designation_name']) ?>)
                                    <?= $already_assigned ? ' - Already Assigned' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label required">Organizer Role</label>
                        <input type="text" 
                               class="form-control" 
                               id="role" 
                               name="role" 
                               placeholder="e.g., Lead Organizer, Co-organizer, Event Manager"
                               value="Organizer"
                               required>
                        <div class="form-text">
                            Specify the organizer's role or responsibility
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> The assigned member will receive a notification and must accept the organizer role.
                    </div>
                    
                    <button type="submit" name="assign_organizer" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>Assign Organizer
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Existing Organizers -->
        <?php if (!empty($existing_organizers)): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Current Organizers</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Designation</th>
                                    <th>Organizer Role</th>
                                    <th>Status</th>
                                    <th>Assigned</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($existing_organizers as $organizer): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($organizer['member_name']) ?></strong></td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?= htmlspecialchars($organizer['designation_name']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($organizer['role']) ?></td>
                                        <td>
                                            <?php
                                            $statusColors = [
                                                'pending' => 'warning',
                                                'accepted' => 'success',
                                                'withdrawn' => 'danger'
                                            ];
                                            $color = $statusColors[$organizer['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?= $color ?>">
                                                <?= ucfirst($organizer['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?= formatDateTime($organizer['assigned_at']) ?>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <!-- Event Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Event Details</h5>
            </div>
            <div class="card-body">
                <h6><?= htmlspecialchars($event['title']) ?></h6>
                <p class="mb-2">
                    <strong>Date:</strong><br>
                    <?= formatDate($event['event_date']) ?>
                </p>
                <p class="mb-2">
                    <strong>Time:</strong><br>
                    <?= formatTime($event['event_time']) ?>
                </p>
                <p class="mb-0">
                    <strong>Venue:</strong><br>
                    <?= htmlspecialchars($event['venue']) ?>
                </p>
            </div>
        </div>
        
        <!-- Guidelines -->
        <div class="card bg-light">
            <div class="card-body">
                <h6 class="card-title">
                    <i class="fas fa-lightbulb text-warning me-2"></i>
                    Organizer Guidelines
                </h6>
                <ul class="small mb-0">
                    <li>Select responsible members with good track records</li>
                    <li>Assign clear roles and responsibilities</li>
                    <li>Organizers will receive notifications</li>
                    <li>They can accept or decline the assignment</li>
                    <li>Consider member availability and workload</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.required::after {
    content: " *";
    color: var(--danger-color);
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>