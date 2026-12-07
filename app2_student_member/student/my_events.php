<?php
define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$user_type = getUserType();
$user_id = getUserId();

if ($user_type === 'student') {
    $data = getStudentRegisteredEvents($user_id);
} else {
    $conn = getDBConnection();
    
    // Get member registrations
    $stmt = $conn->prepare("
        SELECT e.*, p.society_name, mer.registered_at
        FROM member_event_registrations mer
        JOIN events e ON mer.event_id = e.event_id
        JOIN presidents p ON e.president_id = p.president_id
        WHERE mer.member_id = ?
        ORDER BY e.event_date DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Get member team events
    $stmt = $conn->prepare("
        SELECT e.*, p.society_name, gt.team_name, gt.team_number, mtm.joined_at
        FROM member_team_memberships mtm
        JOIN game_teams gt ON mtm.team_id = gt.team_id
        JOIN events e ON gt.event_id = e.event_id
        JOIN presidents p ON e.president_id = p.president_id
        WHERE mtm.member_id = ?
        ORDER BY e.event_date DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $team_events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    $data = ['events' => $events, 'team_events' => $team_events];
}

$page_title = 'My Events';
$show_sidebar = true;
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-ticket-alt me-2"></i>My Events</h1>
    <p class="text-muted">Your registered events</p>
</div>

<?php if (!empty($data['team_events'])): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>Team Events</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Society</th>
                            <th>Team</th>
                            <th>Date</th>
                            <th>Venue</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['team_events'] as $event): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>
                                <td><?= htmlspecialchars($event['society_name']) ?></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($event['team_name']) ?></span></td>
                                <td><?= formatDate($event['event_date']) ?></td>
                                <td><?= htmlspecialchars($event['venue']) ?></td>
                                <td>
                                    <a href="<?= getAppPath('event_details.php?id=' . $event['event_id']) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Regular Events</h5>
    </div>
    <div class="card-body">
        <?php if (empty($data['events'])): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No events registered</h5>
                <a href="<?= getAppPath('/student/events.php') ?>" class="btn btn-primary mt-2">
                    <i class="fas fa-search me-2"></i>Browse Events
                </a>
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
                            <th>Venue</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['events'] as $event): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>
                                <td><?= htmlspecialchars($event['society_name']) ?></td>
                                <td><span class="badge bg-secondary"><?= $event['event_type'] ?></span></td>
                                <td>
                                    <small>
                                        <?= formatDate($event['event_date']) ?><br>
                                        <?= formatTime($event['event_time']) ?>
                                    </small>
                                </td>
                                <td><?= htmlspecialchars($event['venue']) ?></td>
                                <td>
                                    <a href="<?= getAppPath('event_details.php?id=' . $event['event_id']) ?>" class="btn btn-sm btn-outline-primary">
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

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>