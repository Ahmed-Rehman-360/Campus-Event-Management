<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$event_id) {
    $_SESSION['error_message'] = 'Invalid event ID';
    redirectTo(getAppPath('events.php'));
}

$event = getEventDetails($event_id);
if (!$event || $event['approval_status'] !== 'approved') {
    $_SESSION['error_message'] = 'Event not found';
    redirectTo(getAppPath('events.php'));
}

$user_type = getUserType();
$user_id = getUserId();
$conn = getDBConnection();

// Check if already registered
$is_registered = false;
$my_team = null;

if ($user_type === 'student') {
    if ($event['event_type'] === 'Game') {
        $stmt = $conn->prepare("
            SELECT gt.team_id, gt.team_name, gt.team_number 
            FROM team_memberships tm
            JOIN game_teams gt ON tm.team_id = gt.team_id
            WHERE tm.student_id = ? AND gt.event_id = ?
        ");
        $stmt->bind_param("ii", $user_id, $event_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $is_registered = true;
            $my_team = $result->fetch_assoc();
        }
        $stmt->close();
    } else {
        $stmt = $conn->prepare("SELECT registration_id FROM event_registrations WHERE student_id = ? AND event_id = ?");
        $stmt->bind_param("ii", $user_id, $event_id);
        $stmt->execute();
        $is_registered = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    }
} else {
    if ($event['event_type'] === 'Game') {
        $stmt = $conn->prepare("
            SELECT gt.team_id, gt.team_name, gt.team_number 
            FROM member_team_memberships mtm
            JOIN game_teams gt ON mtm.team_id = gt.team_id
            WHERE mtm.member_id = ? AND gt.event_id = ?
        ");
        $stmt->bind_param("ii", $user_id, $event_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $is_registered = true;
            $my_team = $result->fetch_assoc();
        }
        $stmt->close();
    } else {
        $stmt = $conn->prepare("SELECT registration_id FROM member_event_registrations WHERE member_id = ? AND event_id = ?");
        $stmt->bind_param("ii", $user_id, $event_id);
        $stmt->execute();
        $is_registered = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    }
}

$page_title = $event['title'];
$show_sidebar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title"><i class="fas fa-calendar-alt me-2"></i>Event Details</h1>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('events.php') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Events
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <?php if (!empty($event['poster_image_path'])): ?>
                    <img src="<?= getAppPath($event['poster_image_path']) ?>" alt="Poster" class="img-fluid rounded mb-4">
                <?php endif; ?>
                
                <h2 class="mb-3"><?= htmlspecialchars($event['title']) ?></h2>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-2">
                            <strong><i class="fas fa-building me-2"></i>Society:</strong>
                            <?= htmlspecialchars($event['society_name']) ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-tag me-2"></i>Type:</strong>
                            <span class="badge bg-secondary"><?= htmlspecialchars($event['event_type']) ?></span>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-user me-2"></i>Host:</strong>
                            <?= htmlspecialchars($event['host_name']) ?>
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
                    
                    <h5 class="mt-4 mb-3">Teams</h5>
                    <div class="row g-3">
                        <?php foreach ($event['teams'] as $team): ?>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h6><?= htmlspecialchars($team['team_name']) ?></h6>
                                        <p class="mb-2">
                                            <span class="badge bg-<?= $team['current_size'] >= $team['max_size'] ? 'danger' : 'success' ?>">
                                                <?= $team['current_size'] ?>/<?= $team['max_size'] ?> players
                                            </span>
                                        </p>
                                        <?php if (!$is_registered && $team['current_size'] < $team['max_size']): ?>
                                            <a href="<?= getAppPath('join_team.php?team_id=' . $team['team_id']) ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-user-plus me-1"></i>Join Team
                                            </a>
                                        <?php elseif ($my_team && $my_team['team_id'] == $team['team_id']): ?>
                                            <span class="badge bg-success">Your Team</span>
                                        <?php elseif ($team['current_size'] >= $team['max_size']): ?>
                                            <span class="text-muted">Full</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Registration</h5>
            </div>
            <div class="card-body">
                <?php if ($is_registered): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php if ($event['event_type'] === 'Game'): ?>
                            You are registered in <strong><?= htmlspecialchars($my_team['team_name']) ?></strong>
                        <?php else: ?>
                            You are registered for this event
                        <?php endif; ?>
                    </div>
                    <?php if ($event['event_type'] !== 'Game'): ?>
                        <form method="POST" action="<?= getAppPath('register_event.php') ?>">
                            <input type="hidden" name="event_id" value="<?= $event_id ?>">
                            <input type="hidden" name="action" value="unregister">
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="fas fa-times me-2"></i>Unregister
                            </button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($event['event_type'] === 'Game'): ?>
                        <p class="text-muted">Join one of the teams above to participate</p>
                    <?php else: ?>
                        <form method="POST" action="<?= getAppPath('register_event.php') ?>">
                            <input type="hidden" name="event_id" value="<?= $event_id ?>">
                            <input type="hidden" name="action" value="register">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-check me-2"></i>Register Now
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!empty($event['organizers'])): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Organizers</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($event['organizers'] as $org): ?>
                            <li class="list-group-item px-0">
                                <strong><?= htmlspecialchars($org['member_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($org['designation_name']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>