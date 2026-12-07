<?php
/**
 * President - Announce Winners
 * Announce winners for game events
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$event_id) {
    $_SESSION['error_message'] = 'Invalid event ID';
    redirectTo(getAppPath('president/events.php'));
}

// Get event details
$event = getEventDetails($event_id);

if (!$event || $event['president_id'] != $president_id) {
    $_SESSION['error_message'] = 'Event not found or unauthorized';
    redirectTo(getAppPath('president/events.php'));
}

if ($event['event_type'] !== 'Game') {
    $_SESSION['error_message'] = 'Winners can only be announced for game events';
    redirectTo(getAppPath('president/event_details.php?id=' . $event_id));
}

$errors = [];

// Handle winner announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['announce_winners'])) {
    $winners = [];
    
    // Process winners
    if (isset($_POST['winners']) && is_array($_POST['winners'])) {
        foreach ($_POST['winners'] as $winnerData) {
            if (!empty($winnerData['type']) && !empty($winnerData['id']) && !empty($winnerData['placement'])) {
                $winners[] = [
                    'type' => $winnerData['type'],
                    'id' => (int)$winnerData['id'],
                    'placement' => (int)$winnerData['placement'],
                    'award_title' => sanitizeInput($winnerData['award_title'] ?? '')
                ];
            }
        }
    }
    
    if (empty($winners)) {
        $errors[] = 'Please select at least one winner';
    } else {
        $result = announceWinners($president_id, $event_id, $winners);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
            redirectTo(getAppPath('president/event_details.php?id=' . $event_id));
        } else {
            $errors = [$result['error']];
        }
    }
}

// Get teams and their members
$enrolled = getEventEnrolledStudents($event_id, $president_id);
$teams = $enrolled['success'] && $enrolled['type'] === 'game' ? $enrolled['teams'] : [];

// Get existing winners
$existing_winners = getEventWinners($event_id);

// Page configuration
$page_title = 'Announce Winners';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-trophy me-2"></i>Announce Winners
            </h1>
            <p class="text-muted"><?= htmlspecialchars($event['title']) ?></p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('president/event_details.php?id=' . $event_id) ?>" class="btn btn-outline-secondary">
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
        <!-- Winner Selection Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Select Winners</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="winnersForm">
                    <div id="winnersContainer">
                        <!-- Winner Entry 1 (1st Place) -->
                        <div class="winner-entry mb-4 border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">🥇 1st Place</h6>
                                <span class="badge bg-warning">Required</span>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Winner Type</label>
                                    <select class="form-select" name="winners[0][type]" required>
                                        <option value="">Select...</option>
                                        <option value="team">Team</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Select Team</label>
                                    <select class="form-select" name="winners[0][id]" required>
                                        <option value="">Choose team...</option>
                                        <?php foreach ($teams as $team): ?>
                                            <option value="<?= $team['team_id'] ?>">
                                                <?= htmlspecialchars($team['team_name']) ?> 
                                                (<?= $team['current_size'] ?> members)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Award Title (Optional)</label>
                                <input type="text" 
                                       class="form-control" 
                                       name="winners[0][award_title]" 
                                       placeholder="e.g., Champions, First Prize">
                            </div>
                            
                            <input type="hidden" name="winners[0][placement]" value="1">
                        </div>
                        
                        <!-- Winner Entry 2 (2nd Place) -->
                        <div class="winner-entry mb-4 border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">🥈 2nd Place</h6>
                                <span class="badge bg-secondary">Optional</span>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Winner Type</label>
                                    <select class="form-select" name="winners[1][type]">
                                        <option value="">Select...</option>
                                        <option value="team">Team</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Select Team</label>
                                    <select class="form-select" name="winners[1][id]">
                                        <option value="">Choose team...</option>
                                        <?php foreach ($teams as $team): ?>
                                            <option value="<?= $team['team_id'] ?>">
                                                <?= htmlspecialchars($team['team_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Award Title (Optional)</label>
                                <input type="text" 
                                       class="form-control" 
                                       name="winners[1][award_title]" 
                                       placeholder="e.g., Runners Up, Second Prize">
                            </div>
                            
                            <input type="hidden" name="winners[1][placement]" value="2">
                        </div>
                        
                        <!-- Winner Entry 3 (3rd Place) -->
                        <div class="winner-entry mb-4 border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">🥉 3rd Place</h6>
                                <span class="badge bg-secondary">Optional</span>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Winner Type</label>
                                    <select class="form-select" name="winners[2][type]">
                                        <option value="">Select...</option>
                                        <option value="team">Team</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Select Team</label>
                                    <select class="form-select" name="winners[2][id]">
                                        <option value="">Choose team...</option>
                                        <?php foreach ($teams as $team): ?>
                                            <option value="<?= $team['team_id'] ?>">
                                                <?= htmlspecialchars($team['team_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Award Title (Optional)</label>
                                <input type="text" 
                                       class="form-control" 
                                       name="winners[2][award_title]" 
                                       placeholder="e.g., Third Place">
                            </div>
                            
                            <input type="hidden" name="winners[2][placement]" value="3">
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> At least 1st place winner is required. 2nd and 3rd place are optional.
                        Once announced, this will replace any previous winner announcements for this event.
                    </div>
                    
                    <button type="submit" name="announce_winners" class="btn btn-primary btn-lg">
                        <i class="fas fa-trophy me-2"></i>Announce Winners
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Existing Winners -->
        <?php if (!empty($existing_winners)): ?>
            <div class="card">
                <div class="card-header bg-warning">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Previously Announced Winners
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">The following winners were previously announced. Submitting the form above will replace these.</p>
                    <ol>
                        <?php foreach ($existing_winners as $winner): ?>
                            <li>
                                <strong><?= $winner['team_name'] ?? $winner['student_name'] ?></strong>
                                <?php if ($winner['award_title']): ?>
                                    - <?= htmlspecialchars($winner['award_title']) ?>
                                <?php endif; ?>
                                <br>
                                <small class="text-muted">
                                    Placement: <?= $winner['placement'] ?> | 
                                    Announced: <?= formatDateTime($winner['announced_at']) ?>
                                </small>
                            </li>
                        <?php endforeach; ?>
                    </ol>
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
                <p class="mb-0">
                    <strong>Teams:</strong><br>
                    <?= count($teams) ?> teams participated
                </p>
            </div>
        </div>
        
        <!-- Teams Summary -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Participating Teams</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php foreach ($teams as $team): ?>
                        <li class="list-group-item px-0">
                            <strong><?= htmlspecialchars($team['team_name']) ?></strong>
                            <br>
                            <small class="text-muted">
                                <?= $team['current_size'] ?>/<?= $team['max_size'] ?> members
                            </small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>