<?php
/**
 * Admin - All Events
 * View all events with filtering options
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin']);

$admin_id = getUserId();

// Get filter parameters
$filter_status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$filter_type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';
$filter_society = isset($_GET['society']) ? sanitizeInput($_GET['society']) : '';

// Build query
$conn = getDBConnection();
$query = "
    SELECT e.*, p.name as president_name, p.society_name,
    (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
    FROM events e
    JOIN presidents p ON e.president_id = p.president_id
    WHERE 1=1
";

$params = [];
$types = "";

if ($filter_status) {
    $query .= " AND e.approval_status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($filter_type) {
    $query .= " AND e.event_type = ?";
    $params[] = $filter_type;
    $types .= "s";
}

if ($filter_society) {
    $query .= " AND p.society_name = ?";
    $params[] = $filter_society;
    $types .= "s";
}

$query .= " ORDER BY e.event_date DESC, e.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get all societies for filter
$societies = getAllSocieties();

// Page configuration
$page_title = 'All Events';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-calendar-alt me-2"></i>All Events
            </h1>
            <p class="text-muted">View and manage all campus events</p>
        </div>
        <div class="col-md-6 text-md-end">
            <span class="badge bg-primary fs-6 px-3 py-2">
                Total Events: <?= count($events) ?>
            </span>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="/campus_event_management/app1_admin_president/admin/events.php" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="waiting_approval" <?= $filter_status === 'waiting_approval' ? 'selected' : '' ?>>Waiting Approval</option>
                    <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Event Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="Seminar" <?= $filter_type === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
                    <option value="Workshop" <?= $filter_type === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                    <option value="Game" <?= $filter_type === 'Game' ? 'selected' : '' ?>>Game</option>
                </select>
            </div>
            
            <div class="col-md-4">
                <label class="form-label">Society</label>
                <select name="society" class="form-select">
                    <option value="">All Societies</option>
                    <?php foreach ($societies as $society): ?>
                        <option value="<?= htmlspecialchars($society['society_name']) ?>" 
                                <?= $filter_society === $society['society_name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($society['society_name']) ?>
                        </option>
                    <?php endforeach; ?>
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
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No events found</h5>
                <p class="text-muted">Try adjusting your filters</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Society</th>
                            <th>Type</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Registrations</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($event['poster_image_path'])): ?>
                                            <img src="<?= htmlspecialchars($event['poster_image_path']) ?>" 
                                                 alt="Poster" 
                                                 class="rounded me-3" 
                                                 style="width: 50px; height: 50px; object-fit: cover;">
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
                                    <span class="badge bg-info">
                                        <?= $event['registration_count'] ?> registered
                                    </span>
                                </td>
                                <td>
                                    <a href="/campus_event_management/app1_admin_president/admin/event_details.php?id=<?= $event['event_id'] ?>" 
                                       class="btn btn-sm btn-outline-primary"
                                       data-bs-toggle="tooltip" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>