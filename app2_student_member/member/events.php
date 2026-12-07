<?php
define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$filter_type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';
$filter_society = isset($_GET['society']) ? sanitizeInput($_GET['society']) : '';

$filters = [];
if ($filter_type) $filters['event_type'] = $filter_type;
if ($filter_society) $filters['society_name'] = $filter_society;

$events = getUpcomingEvents($filters);
$societies = getAllSocieties();

$page_title = 'Browse Events';
$show_sidebar = true;
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-calendar-alt me-2"></i>Browse Events</h1>
    <p class="text-muted">Discover upcoming campus events</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Event Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="Seminar" <?= $filter_type === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
                    <option value="Workshop" <?= $filter_type === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                    <option value="Game" <?= $filter_type === 'Game' ? 'selected' : '' ?>>Game</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Society</label>
                <select name="society" class="form-select">
                    <option value="">All Societies</option>
                    <?php foreach ($societies as $s): ?>
                        <option value="<?= htmlspecialchars($s['society_name']) ?>" <?= $filter_society === $s['society_name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['society_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>Filter</button>
            </div>
        </form>
    </div>
</div>

<?php if (empty($events)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No events found</h5>
            <p class="text-muted">Check back later for new events</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($events as $event): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 event-card">
                    <?php if (!empty($event['poster_image_path'])): ?>
                        <img src="<?= getAppPath($event['poster_image_path']) ?>" class="card-img-top" alt="Poster" style="height: 200px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body">
                        <span class="badge bg-secondary mb-2"><?= htmlspecialchars($event['event_type']) ?></span>
                        <h5 class="card-title"><?= htmlspecialchars($event['title']) ?></h5>
                        <p class="card-text text-muted mb-2">
                            <i class="fas fa-building me-1"></i><?= htmlspecialchars($event['society_name']) ?>
                        </p>
                        <p class="card-text">
                            <small>
                                <i class="fas fa-calendar me-1"></i><?= formatDate($event['event_date']) ?><br>
                                <i class="fas fa-clock me-1"></i><?= formatTime($event['event_time']) ?><br>
                                <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($event['venue']) ?>
                            </small>
                        </p>
                        <a href="<?= getAppPath('/student/event_details.php?id=' . $event['event_id']) ?>" class="btn btn-primary w-100">
                            <i class="fas fa-info-circle me-1"></i>View Details
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<style>
.event-card { transition: transform 0.3s ease, box-shadow 0.3s ease; }
.event-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
</style>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>