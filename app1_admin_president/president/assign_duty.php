<?php
/**
 * President - Assign Duty
 * Assign duties to society members for events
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
    redirectTo('/campus_event_management/app1_admin_president/president/duties.php');
}

// Get event details
$event = getEventDetails($event_id);

if (!$event || $event['president_id'] != $president_id) {
    $_SESSION['error_message'] = 'Event not found or unauthorized';
    redirectTo('/campus_event_management/app1_admin_president/president/duties.php');
}

if ($event['approval_status'] !== 'approved') {
    $_SESSION['error_message'] = 'Can only assign duties to approved events';
    redirectTo('/campus_event_management/app1_admin_president/president/event_details.php?id=' . $event_id);
}

$errors = [];

// Handle duty assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_duty'])) {
    $member_id = (int)$_POST['member_id'];
    $description = sanitizeInput($_POST['duty_description']);
    $start_time = sanitizeInput($_POST['duty_start_time']);
    $end_time = sanitizeInput($_POST['duty_end_time']);
    $override = isset($_POST['override_conflict']);
    
    $result = assignDuty($president_id, $event_id, $member_id, $description, $start_time, $end_time, $override);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        redirectTo('/campus_event_management/app1_admin_president/president/assign_duty.php?event_id=' . $event_id);
    } else {
        if (isset($result['requires_override'])) {
            $errors[] = $result['error'] . ' Check the override option to assign anyway.';
        } else {
            $errors = [$result['error']];
        }
    }
}

// Get available members
$availableResult = getAvailableMembersForDuty($president_id, $event_id, $event['event_time'], $event['event_end_time']);
$available_members = $availableResult['success'] ? $availableResult['available'] : [];
$unavailable_members = $availableResult['success'] ? $availableResult['unavailable'] : [];

// Get existing duties
$dutiesResult = getEventDuties($event_id, $president_id);
$existing_duties = $dutiesResult['success'] ? $dutiesResult['duties'] : [];

// Page configuration
$page_title = 'Assign Duty';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-user-plus me-2"></i>Assign Duty
            </h1>
            <p class="text-muted"><?= htmlspecialchars($event['title']) ?></p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="/campus_event_management/app1_admin_president/president/duties.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Duties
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
        <!-- Assign Duty Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Assign New Duty</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="member_id" class="form-label required">Select Member</label>
                        <select class="form-select" id="member_id" name="member_id" required>
                            <option value="">Choose a member...</option>
                            <?php if (!empty($available_members)): ?>
                                <optgroup label="Available Members">
                                    <?php foreach ($available_members as $member): ?>
                                        <option value="<?= $member['member_id'] ?>">
                                            <?= htmlspecialchars($member['name']) ?> 
                                            (<?= htmlspecialchars($member['designation_name']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($unavailable_members)): ?>
                                <optgroup label="Unavailable/Conflicted">
                                    <?php foreach ($unavailable_members as $member): ?>
                                        <option value="<?= $member['member_id'] ?>">
                                            <?= htmlspecialchars($member['name']) ?> 
                                            (<?= htmlspecialchars($member['designation_name']) ?>) - 
                                            <?= $member['has_conflict'] ? 'HAS CONFLICT' : 'NOT AVAILABLE' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <div class="form-text">
                            Available members have matching time slots. Others may have conflicts.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="duty_description" class="form-label required">Duty Description</label>
                        <textarea class="form-control" 
                                  id="duty_description" 
                                  name="duty_description" 
                                  rows="3" 
                                  placeholder="Describe the duty responsibilities..."
                                  required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="duty_start_time" class="form-label required">Start Time</label>
                            <input type="time" 
                                   class="form-control" 
                                   id="duty_start_time" 
                                   name="duty_start_time" 
                                   value="<?= date('H:i', strtotime($event['event_time'])) ?>"
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="duty_end_time" class="form-label required">End Time</label>
                            <input type="time" 
                                   class="form-control" 
                                   id="duty_end_time" 
                                   name="duty_end_time" 
                                   value="<?= date('H:i', strtotime($event['event_end_time'])) ?>"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" 
                               type="checkbox" 
                               id="override_conflict" 
                               name="override_conflict">
                        <label class="form-check-label" for="override_conflict">
                            Override conflicts and assign anyway
                        </label>
                        <div class="form-text">
                            Use this if you need to assign despite time conflicts
                        </div>
                    </div>
                    
                    <button type="submit" name="assign_duty" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>Assign Duty
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Existing Duties -->
        <?php if (!empty($existing_duties)): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Assigned Duties</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Duty</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($existing_duties as $duty): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($duty['member_name']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($duty['designation_name']) ?></small>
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
                <p class="mb-2">
                    <strong>Date:</strong><br>
                    <?= formatDate($event['event_date']) ?>
                </p>
                <p class="mb-2">
                    <strong>Time:</strong><br>
                    <?= formatTime($event['event_time']) ?> - <?= formatTime($event['event_end_time']) ?>
                </p>
                <p class="mb-0">
                    <strong>Venue:</strong><br>
                    <?= htmlspecialchars($event['venue']) ?>
                </p>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Member Availability</h5>
            </div>
            <div class="card-body text-center">
                <div class="row">
                    <div class="col-6">
                        <h3 class="text-success"><?= count($available_members) ?></h3>
                        <small class="text-muted">Available</small>
                    </div>
                    <div class="col-6">
                        <h3 class="text-warning"><?= count($unavailable_members) ?></h3>
                        <small class="text-muted">Unavailable</small>
                    </div>
                </div>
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