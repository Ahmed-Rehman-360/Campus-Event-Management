<?php
define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$user_type = getUserType();
$user_id = getUserId();
$user_name = $_SESSION['user_name'];

$conn = getDBConnection();
$stats = [];

if ($user_type === 'student') {
    // Student stats
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM event_registrations WHERE student_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['my_events'] = $stmt->get_result()->fetch_assoc()['count'];
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count FROM team_memberships tm
        JOIN game_teams gt ON tm.team_id = gt.team_id
        WHERE tm.student_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['my_teams'] = $stmt->get_result()->fetch_assoc()['count'];
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM events WHERE approval_status = 'approved' AND event_date >= CURDATE()");
    $stats['upcoming_events'] = $stmt->fetch_assoc()['count'];
} else {
    // Member stats
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM event_duties WHERE member_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['pending_duties'] = $stmt->get_result()->fetch_assoc()['count'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM event_duties WHERE member_id = ? AND status = 'accepted'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['accepted_duties'] = $stmt->get_result()->fetch_assoc()['count'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM event_organizers WHERE member_id = ? AND status = 'accepted'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats['organizer_count'] = $stmt->get_result()->fetch_assoc()['count'];
}

// Upcoming events
$upcoming = [];
$result = $conn->query("
    SELECT e.*, p.society_name
    FROM events e
    JOIN presidents p ON e.president_id = p.president_id
    WHERE e.approval_status = 'approved'
    AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC
    LIMIT 5
");

if ($result && $result instanceof mysqli_result) {
    $upcoming = $result->fetch_all(MYSQLI_ASSOC);
}


$page_title = 'Dashboard';
$show_sidebar = true;
include __DIR__ . '/includes/header.php';?>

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
                <?= ucfirst($user_type) ?> Panel
            </span>
        </div>
    </div>
</div>

<?php if ($user_type === 'student'): ?>
    <!-- Student Stats -->
    <div class="row g-4 mb-4">
        <div class="col-xl-4 col-lg-6">
            <div class="stats-card bg-gradient-primary">
                <div class="stats-icon"><i class="fas fa-ticket-alt"></i></div>
                <div class="stats-content">
                    <h3><?= $stats['my_events'] ?></h3>
                    <p>My Events</p>
                    <a href="<?= getAppPath('/student/my_events.php') ?>" class="stats-link">View All <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-6">
            <div class="stats-card bg-gradient-success">
                <div class="stats-icon"><i class="fas fa-users"></i></div>
                <div class="stats-content">
                    <h3><?= $stats['my_teams'] ?></h3>
                    <p>My Teams</p>
                    <a href="<?= getAppPath('/student/my_events.php') ?>" class="stats-link">View <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-6">
            <div class="stats-card bg-gradient-info">
                <div class="stats-icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="stats-content">
                    <h3><?= $stats['upcoming_events'] ?></h3>
                    <p>Upcoming Events</p>
                    <a href="<?= getAppPath('/student/events.php') ?>" class="stats-link">Browse <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Member Stats -->
    <div class="row g-4 mb-4">
        <div class="col-xl-4 col-lg-6">
            <div class="stats-card bg-gradient-warning">
                <div class="stats-icon"><i class="fas fa-clock"></i></div>
                <div class="stats-content">
                    <h3><?= $stats['pending_duties'] ?></h3>
                    <p>Pending Duties</p>
                    <a href="<?= getAppPath('/member/my_duties.php') ?>" class="stats-link">Review <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-6">
            <div class="stats-card bg-gradient-success">
                <div class="stats-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stats-content">
                    <h3><?= $stats['accepted_duties'] ?></h3>
                    <p>Accepted Duties</p>
                    <a href="<?= getAppPath('/member/my_duties.php') ?>" class="stats-link">View <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-6">
            <div class="stats-card bg-gradient-info">
                <div class="stats-icon"><i class="fas fa-user-tie"></i></div>
                <div class="stats-content">
                    <h3><?= $stats['organizer_count'] ?></h3>
                    <p>Organizer Roles</p>
                    <a href="<?= getAppPath('/member/my_duties.php') ?>" class="stats-link">View <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Upcoming Events -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-calendar text-primary me-2"></i>Upcoming Events</h5>
        <a href="<?= getAppPath('events.php') ?>" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (empty($upcoming)): ?>
            <p class="text-center text-muted py-3">No upcoming events</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>Event</th><th>Society</th><th>Type</th><th>Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($upcoming)): ?>
    <p class="text-center text-muted py-3">No upcoming events</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Society</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($upcoming as $event): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>
                        <td><?= htmlspecialchars($event['society_name']) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($event['event_type']) ?></span></td>
                        <td><?= formatDate($event['event_date']) ?></td>
                        <td>
                            <a href="<?= getAppPath('event_details.php?id=' . (int)$event['event_id']) ?>"
                               class="btn btn-sm btn-outline-primary">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.stats-card { padding: 2rem; border-radius: 15px; color: white; position: relative; overflow: hidden; transition: transform 0.3s ease; }
.stats-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.2); }
.bg-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.bg-gradient-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
.bg-gradient-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
.bg-gradient-info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
.stats-icon { position: absolute; right: 20px; top: 50%; transform: translateY(-50%); font-size: 4rem; opacity: 0.2; }
.stats-content h3 { font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem; }
.stats-link { color: white; text-decoration: none; opacity: 0.9; }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>