<?php
/**
 * President - My Events
 * View and manage society events
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();

// Get filter parameters
$filter_status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$filter_type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';

// Build filter array
$filters = [];
if ($filter_status) $filters['status'] = $filter_status;
if ($filter_type) $filters['type'] = $filter_type;

// Get events
$events = getPresidentEvents($president_id, $filters);

// Page configuration
$page_title = 'My Events';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-calendar-alt me-2"></i>My Events
            </h1>
            <p class="text-muted">Manage your society's events</p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('/president/create_event.php') ?>" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Create Event
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= getAppPath('/president/events.php') ?>" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="waiting_approval" <?= $filter_status === 'waiting_approval' ? 'selected' : '' ?>>Waiting Approval</option>
                    <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    <option value="draft" <?= $filter_status === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
            
            <div class="col-md-5">
                <label class="form-label">Event Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="Seminar" <?= $filter_type === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
                    <option value="Workshop" <?= $filter_type === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                    <option value="Game" <?= $filter_type === 'Game' ? 'selected' : '' ?>>Game</option>
                </select>
            </div>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Events List -->
<div class="card">
    <div class="card-body">
        <?php if (empty($events)): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-plus fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No events found</h5>
                <p class="text-muted">Create your first event to get started!</p>
                <a href="<?= getAppPath('/president/create_event.php') ?>" class="btn btn-primary mt-2">
                    <i class="fas fa-plus-circle me-2"></i>Create Event
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Event Title</th>
                            <th>Type</th>
                            <th>Date & Time</th>
                            <th>Venue</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($event['poster_image_path'])): ?>
                                            <img src="<?= getAppPath($event['poster_image_path']) ?>" 
                                                 alt="Poster" 
                                                 class="rounded me-3" 
                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                        <?php endif; ?>
                                        <strong><?= htmlspecialchars($event['title']) ?></strong>
                                    </div>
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
                                <td><?= htmlspecialchars($event['venue']) ?></td>
                                <td>
                                    <?php
                                    $statusColors = [
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'waiting_approval' => 'warning',
                                        'draft' => 'secondary'
                                    ];
                                    $color = $statusColors[$event['approval_status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $color ?>">
                                        <?= ucfirst(str_replace('_', ' ', $event['approval_status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= getAppPath('/president/event_details.php?id=' . $event['event_id']) ?>" 
                                       class="btn btn-sm btn-outline-primary"
                                       data-bs-toggle="tooltip" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($event['approval_status'] !== 'approved'): ?>
                                        <a href="<?= getAppPath('/president/edit_event.php?id=' . $event['event_id']) ?>" 
                                           class="btn btn-sm btn-outline-warning"
                                           data-bs-toggle="tooltip" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($event['approval_status'] === 'draft'): ?>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="deleteEvent(<?= $event['event_id'] ?>)"
                                                data-bs-toggle="tooltip" 
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function deleteEvent(eventId) {
    if (confirm('Are you sure you want to delete this event? This action cannot be undone.')) {
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= getAppPath("/campus_event_management/app1_admin_president/president/delete_event.php") ?>';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'event_id';
        input.value = eventId;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>