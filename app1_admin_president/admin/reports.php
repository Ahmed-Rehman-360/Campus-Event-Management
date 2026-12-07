<?php
/**
 * Admin - Reports & Analytics
 * View system statistics and reports
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin']);

$admin_id = getUserId();
$conn = getDBConnection();

// Get statistics
$stats = [];

// Total Societies
$stmt = $conn->query("SELECT COUNT(*) as count FROM presidents WHERE approval_status = 'approved'");
$stats['total_societies'] = $stmt->fetch_assoc()['count'];

// Total Events
$stmt = $conn->query("SELECT COUNT(*) as count FROM events WHERE approval_status = 'approved'");
$stats['total_events'] = $stmt->fetch_assoc()['count'];

// Total Students
$stmt = $conn->query("SELECT COUNT(*) as count FROM students");
$stats['total_students'] = $stmt->fetch_assoc()['count'];

// Total Society Members
$stmt = $conn->query("SELECT COUNT(*) as count FROM society_members WHERE approval_status = 'approved'");
$stats['total_members'] = $stmt->fetch_assoc()['count'];

// Events by Type
$stmt = $conn->query("
    SELECT event_type, COUNT(*) as count 
    FROM events 
    WHERE approval_status = 'approved'
    GROUP BY event_type
");
$events_by_type = $stmt->fetch_all(MYSQLI_ASSOC);

// Events by Month (Last 6 months)
$stmt = $conn->query("
    SELECT DATE_FORMAT(event_date, '%Y-%m') as month, COUNT(*) as count
    FROM events
    WHERE approval_status = 'approved' 
    AND event_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$events_by_month = $stmt->fetch_all(MYSQLI_ASSOC);

// Top Societies by Events
$stmt = $conn->query("
    SELECT p.society_name, COUNT(e.event_id) as event_count
    FROM presidents p
    LEFT JOIN events e ON p.president_id = e.president_id AND e.approval_status = 'approved'
    WHERE p.approval_status = 'approved'
    GROUP BY p.president_id
    ORDER BY event_count DESC
    LIMIT 5
");
$top_societies = $stmt->fetch_all(MYSQLI_ASSOC);

// Recent Activity
$stmt = $conn->query("
    SELECT * FROM activity_logs
    ORDER BY created_at DESC
    LIMIT 20
");
$recent_activity = $stmt->fetch_all(MYSQLI_ASSOC);

// Page configuration
$page_title = 'Reports & Analytics';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <h1 class="page-title">
        <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
    </h1>
    <p class="text-muted">System statistics and insights</p>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-primary">
            <div class="stats-icon">
                <i class="fas fa-building"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_societies'] ?></h3>
                <p>Active Societies</p>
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
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-info">
            <div class="stats-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_students'] ?></h3>
                <p>Registered Students</p>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-6">
        <div class="stats-card bg-gradient-warning">
            <div class="stats-icon">
                <i class="fas fa-user-friends"></i>
            </div>
            <div class="stats-content">
                <h3><?= $stats['total_members'] ?></h3>
                <p>Society Members</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Events by Type -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>Events by Type
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($events_by_type)): ?>
                    <p class="text-muted text-center py-3">No data available</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Event Type</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = array_sum(array_column($events_by_type, 'count'));
                                foreach ($events_by_type as $type): 
                                    $percentage = $total > 0 ? round(($type['count'] / $total) * 100, 1) : 0;
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($type['event_type']) ?></td>
                                        <td><strong><?= $type['count'] ?></strong></td>
                                        <td>
                                            <div class="progress" style="height: 25px;">
                                                <div class="progress-bar bg-primary" 
                                                     role="progressbar" 
                                                     style="width: <?= $percentage ?>%">
                                                    <?= $percentage ?>%
                                                </div>
                                            </div>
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
    
    <!-- Top Societies -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-trophy me-2"></i>Top Societies by Events
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($top_societies)): ?>
                    <p class="text-muted text-center py-3">No data available</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php 
                        $rank = 1;
                        foreach ($top_societies as $society): 
                        ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary me-2">#<?= $rank ?></span>
                                        <strong><?= htmlspecialchars($society['society_name']) ?></strong>
                                    </div>
                                    <span class="badge bg-success"><?= $society['event_count'] ?> events</span>
                                </div>
                            </div>
                        <?php 
                            $rank++;
                        endforeach; 
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Events Timeline -->
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>Events Timeline (Last 6 Months)
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($events_by_month)): ?>
                    <p class="text-muted text-center py-3">No data available</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Events</th>
                                    <th>Trend</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events_by_month as $data): ?>
                                    <tr>
                                        <td><?= date('F Y', strtotime($data['month'] . '-01')) ?></td>
                                        <td><strong><?= $data['count'] ?></strong></td>
                                        <td>
                                            <div class="progress" style="height: 20px; width: 200px;">
                                                <div class="progress-bar" 
                                                     role="progressbar" 
                                                     style="width: <?= ($data['count'] * 10) ?>%">
                                                </div>
                                            </div>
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
    
    <!-- Recent Activity Log -->
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Recent Activity
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activity)): ?>
                    <p class="text-muted text-center py-3">No activity yet</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th>IP Address</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_activity as $log): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-<?= $log['user_type'] === 'admin' ? 'danger' : 'primary' ?>">
                                                <?= ucfirst($log['user_type']) ?>
                                            </span>
                                            ID: <?= $log['user_id'] ?>
                                        </td>
                                        <td><?= htmlspecialchars($log['action']) ?></td>
                                        <td>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($log['details'] ?? '-') ?>
                                            </small>
                                        </td>
                                        <td><small><?= htmlspecialchars($log['ip_address'] ?? '-') ?></small></td>
                                        <td>
                                            <small class="text-muted">
                                                <?= formatDateTime($log['created_at']) ?>
                                            </small>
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

<style>
.stats-card {
    padding: 2rem;
    border-radius: 15px;
    color: white;
    position: relative;
    overflow: hidden;
    transition: transform 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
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
    margin: 0;
    opacity: 0.9;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>