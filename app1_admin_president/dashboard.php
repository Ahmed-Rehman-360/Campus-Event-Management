<?php
/**
 * Dashboard - Admin & President
 * Role-based dashboard with statistics and quick actions
 */

define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

// Security check
requireLogin();
checkUserType(['admin', 'president']);

$user_type = getUserType();
$user_id = getUserId();
$user_name = $_SESSION['user_name'];

// Page configuration
$page_title = 'Dashboard - ' . ucfirst($user_type);
$show_sidebar = true;

// Get statistics based on user type
$conn = getDBConnection();

if ($user_type === 'admin') {
    // Admin Statistics
    $stats = [];
    
    // Pending Events
    $stmt = $conn->query("SELECT COUNT(*) as count FROM events WHERE approval_status = 'waiting_approval'");
    $stats['pending_events'] = $stmt->fetch_assoc()['count'];
    
    // Pending Presidents
    $stmt = $conn->query("SELECT COUNT(*) as count FROM presidents WHERE approval_status = 'pending'");
    $stats['pending_presidents'] = $stmt->fetch_assoc()['count'];
    
    // Total Approved Events
    $stmt = $conn->query("SELECT COUNT(*) as count FROM events WHERE approval_status = 'approved'");
    $stats['total_events'] = $stmt->fetch_assoc()['count'];
    
    // Total Societies
    $stmt = $conn->query("SELECT COUNT(*) as count FROM presidents WHERE approval_status = 'approved'");
    $stats['total_societies'] = $stmt->fetch_assoc()['count'];
    
    // Recent Events (Past 6 months)
    $stmt = $conn->query("
        SELECT e.*, p.society_name, p.name as president_name
        FROM events e
        JOIN presidents p ON e.president_id = p.president_id
        WHERE e.event_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        ORDER BY e.event_date DESC
        LIMIT 10
    ");
    $recent_events = $stmt->fetch_all(MYSQLI_ASSOC);
    
    // Pending Approvals
    $stmt = $conn->query("
        SELECT e.*, p.society_name, p.name as president_name
        FROM events e
        JOIN presidents p ON e.president_id = p.president_id
        WHERE e.approval_status = 'waiting_approval'
        ORDER BY e.created_at DESC
        LIMIT 5
    ");
    $pending_approvals = $stmt->fetch_all(MYSQLI_ASSOC);
    
} else {
    // President Statistics
    $stats = [];
    
    // Total Events
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM events WHERE president_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['total_events'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // Upcoming Events
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM events WHERE president_id = ? AND approval_status = 'approved' AND event_date >= CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['upcoming_events'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // Pending Approval
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM events WHERE president_id = ? AND approval_status = 'waiting_approval'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['pending_events'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // Total Members
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM society_members WHERE president_id = ? AND approval_status = 'approved'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['total_members'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // Pending Members
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM society_members WHERE president_id = ? AND approval_status = 'pending'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['pending_members'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // Recent Events
    $stmt = $conn->prepare("
        SELECT * FROM events 
        WHERE president_id = ? 
        ORDER BY event_date DESC 
        LIMIT 5
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $recent_events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Include header
include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </h1>
            <p class="text-muted">Welcome back, <?= htmlspecialchars($user_name) ?>!</p>
        </div>
        <div class="col-md-6 text-md-end">
            <span class="badge bg-primary fs-6 px-3 py-2">
                <i class="fas fa-circle pulse me-2"></i><?= ucfirst($user_type) ?> Panel
            </span>
        </div>
    </div>
</div>

<?php if ($user_type === 'admin'): ?>
    <!-- ADMIN DASHBOARD -->
    
    <!-- Statistics Cards -->
    <!-- ADMIN DASHBOARD SECTION - Replace your stats cards links with these -->

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-warning">
            <div class="stats-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['pending_events'] ?></h3>
                <p>Pending Events</p>
                <a href="<?= $app_base ?>/admin/pending_approvals.php" class="stats-link">
                    Review Now <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-info">
            <div class="stats-icon">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['pending_presidents'] ?></h3>
                <p>Pending Presidents</p>
                <a href="<?= $app_base ?>/admin/pending_approvals.php?tab=presidents" class="stats-link">
                    Review Now <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-success">
            <div class="stats-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_events'] ?></h3>
                <p>Total Events</p>
                <a href="<?= $app_base ?>/admin/events.php" class="stats-link">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-primary">
            <div class="stats-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_societies'] ?></h3>
                <p>Active Societies</p>
                <a href="<?= $app_base ?>/admin/presidents.php" class="stats-link">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ADMIN: Pending Approvals Card Header -->
<div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">
        <i class="fas fa-hourglass-half text-warning me-2"></i>
        Pending Approvals
    </h5>
    <a href="<?= $app_base ?>/admin/pending_approvals.php" class="btn btn-sm btn-outline-primary">
        View All
    </a>
</div>

<!-- ADMIN: Event Details Link -->
<a href="<?= $app_base ?>/admin/event_details.php?id=<?= $event['event_id'] ?>" class="btn btn-sm btn-success me-1">
    <i class="fas fa-check me-1"></i>Review
</a>

<!-- ADMIN: Recent Events Card Header -->
<div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">
        <i class="fas fa-history text-primary me-2"></i>
        Recent Events
    </h5>
    <a href="<?= $app_base ?>/admin/events.php" class="btn btn-sm btn-outline-primary">
        View All
    </a>
</div>

<!-- ============================================ -->
<!-- PRESIDENT DASHBOARD SECTION -->
<!-- ============================================ -->

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-primary">
            <div class="stats-icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_events'] ?></h3>
                <p>Total Events</p>
                <a href="<?= $app_base ?>/president/events.php" class="stats-link">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-success">
            <div class="stats-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['upcoming_events'] ?></h3>
                <p>Upcoming Events</p>
                <a href="<?= $app_base ?>/president/events.php?filter=upcoming" class="stats-link">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-warning">
            <div class="stats-icon">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['pending_events'] ?></h3>
                <p>Pending Approval</p>
                <a href="<?= $app_base ?>/president/events.php?status=waiting_approval" class="stats-link">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-info">
            <div class="stats-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_members'] ?></h3>
                <p>Society Members</p>
                <a href="<?= $app_base ?>/president/members.php" class="stats-link">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row g-3">
    <div class="col-lg-3 col-md-6">
        <a href="<?= $app_base ?>/president/create_event.php" class="quick-action-card">
            <i class="fas fa-plus-circle"></i>
            <span>Create Event</span>
        </a>
    </div>
    <div class="col-lg-3 col-md-6">
        <a href="<?= $app_base ?>/president/members.php" class="quick-action-card">
            <i class="fas fa-user-friends"></i>
            <span>View Members</span>
        </a>
    </div>
    <div class="col-lg-3 col-md-6">
        <a href="<?= $app_base ?>/president/pending_members.php" class="quick-action-card">
            <i class="fas fa-user-clock"></i>
            <span>Approve Members 
                <?php if ($stats['pending_members'] > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $stats['pending_members'] ?></span>
                <?php endif; ?>
            </span>
        </a>
    </div>
    <div class="col-lg-3 col-md-6">
        <a href="<?= $app_base ?>/president/duties.php" class="quick-action-card">
            <i class="fas fa-tasks"></i>
            <span>Manage Duties</span>
        </a>
    </div>
</div>

<!-- PRESIDENT: Recent Events Card Header -->
<div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">
        <i class="fas fa-calendar text-primary me-2"></i>
        Recent Events
    </h5>
    <a href="<?= $app_base ?>/president/events.php" class="btn btn-sm btn-outline-primary">
        View All Events
    </a>
</div>

<!-- No Events Message -->
<a href="<?= $app_base ?>/president/create_event.php" class="btn btn-primary mt-2">
    <i class="fas fa-plus-circle me-2"></i>Create Event
</a>

<!-- PRESIDENT: Event Details & Edit Links -->
<a href="<?= $app_base ?>/president/event_details.php?id=<?= $event['event_id'] ?>" 
   class="btn btn-sm btn-outline-primary"
   data-bs-toggle="tooltip" 
   title="View Details">
    <i class="fas fa-eye"></i>
</a>
<?php if ($event['approval_status'] !== 'approved'): ?>
    <a href="<?= $app_base ?>/president/edit_event.php?id=<?= $event['event_id'] ?>" 
       class="btn btn-sm btn-outline-warning"
       data-bs-toggle="tooltip" 
       title="Edit">
        <i class="fas fa-edit"></i>
    </a>
<?php endif; ?>

<?php else: ?>
    <!-- PRESIDENT DASHBOARD -->
    
    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-lg-6">
            <div class="stats-card bg-gradient-primary">
                <div class="stats-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stats-content">
                    <h3><?= $stats['total_events'] ?></h3>
                    <p>Total Events</p>
                    <a href="president/events.php" class="stats-link">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-6">
            <div class="stats-card bg-gradient-success">
                <div class="stats-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stats-content">
                    <h3><?= $stats['upcoming_events'] ?></h3>
                    <p>Upcoming Events</p>
                    <a href="president/events.php?filter=upcoming" class="stats-link">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-6">
            <div class="stats-card bg-gradient-warning">
                <div class="stats-icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="stats-content">
                    <h3><?= $stats['pending_events'] ?></h3>
                    <p>Pending Approval</p>
                    <a href="president/events.php?status=waiting_approval" class="stats-link">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-6">
            <div class="stats-card bg-gradient-info">
                <div class="stats-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stats-content">
                    <h3><?= $stats['total_members'] ?></h3>
                    <p>Society Members</p>
                    <a href="/campus_event_management/app1_admin_president/president/members.php" class="stats-link">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row g-4 mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt text-warning me-2"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-lg-3 col-md-6">
                            <a href="president/create_event.php" class="quick-action-card">
                                <i class="fas fa-plus-circle"></i>
                                <span>Create Event</span>
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <a href="/campus_event_management/app1_admin_president/president/members.php" class="quick-action-card">
                                <i class="fas fa-user-friends"></i>
                                <span>View Members</span>
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <a href="/campus_event_management/app1_admin_president/president/pending_members.php" class="quick-action-card">
                                <i class="fas fa-user-clock"></i>
                                <span>Approve Members 
                                    <?php if ($stats['pending_members'] > 0): ?>
                                        <span class="badge bg-danger ms-1"><?= $stats['pending_members'] ?></span>
                                    <?php endif; ?>
                                </span>
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <a href="president/duties.php" class="quick-action-card">
                                <i class="fas fa-tasks"></i>
                                <span>Manage Duties</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Events -->
    <div class="row g-4">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-calendar text-primary me-2"></i>
                        Recent Events
                    </h5>
                    <a href="president/events.php" class="btn btn-sm btn-outline-primary">
                        View All Events
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_events)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-plus fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No events created yet</h5>
                            <p class="text-muted">Create your first event to get started!</p>
                            <a href="president/create_event.php" class="btn btn-primary mt-2">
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
                                    <?php foreach ($recent_events as $event): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($event['title']) ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= $event['event_type'] ?></span>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="fas fa-calendar me-1"></i><?= formatDate($event['event_date']) ?><br>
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
                                                <a href="president/event_details.php?id=<?= $event['event_id'] ?>" 
                                                   class="btn btn-sm btn-outline-primary"
                                                   data-bs-toggle="tooltip" 
                                                   title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($event['approval_status'] !== 'approved'): ?>
                                                    <a href="president/edit_event.php?id=<?= $event['event_id'] ?>" 
                                                       class="btn btn-sm btn-outline-warning"
                                                       data-bs-toggle="tooltip" 
                                                       title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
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
        </div>
    </div>
<?php endif; ?>

<style>
/* Dashboard Specific Styles */
.stats-card {
    padding: 2rem;
    border-radius: 15px;
    color: white;
    position: relative;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
}

.bg-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.bg-gradient-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.bg-gradient-warning {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.bg-gradient-info {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

.stats-icon {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 4rem;
    opacity: 0.2;
}

.stats-content h3 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.stats-content p {
    margin-bottom: 0.5rem;
    opacity: 0.9;
    font-size: 1rem;
}

.stats-link {
    color: white;
    text-decoration: none;
    font-size: 0.9rem;
    opacity: 0.9;
    transition: opacity 0.3s ease;
}

.stats-link:hover {
    opacity: 1;
    color: white;
}

.quick-action-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
    border: 2px dashed var(--border-color);
    border-radius: 10px;
    text-decoration: none;
    color: var(--text-primary);
    transition: all 0.3s ease;
}

.quick-action-card:hover {
    border-color: var(--primary-color);
    background: rgba(37, 99, 235, 0.05);
    transform: translateY(-3px);
}

.quick-action-card i {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: var(--primary-color);
}

.quick-action-card span {
    font-weight: 600;
    text-align: center;
}

.page-header {
    margin-bottom: 2rem;
}

.page-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.pulse {
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
</style>

<?php include 'includes/footer.php'; ?>