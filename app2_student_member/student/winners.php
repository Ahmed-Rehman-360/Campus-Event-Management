<?php
define('ACCESS_ALLOWED', true);
require_once dirname(__DIR__) . '/config_app.php';

requireLogin();
checkUserType(['student', 'member']);

$filter_society = isset($_GET['society']) ? sanitizeInput($_GET['society']) : '';

$filters = [];
if ($filter_society) $filters['society_name'] = $filter_society;

$winners = getAllGameWinners($filters);
$societies = getAllSocieties();

$page_title = 'Winners';
$show_sidebar = true;
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-trophy me-2"></i>Game Winners</h1>
    <p class="text-muted">View winners of past game events</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-10">
                <label class="form-label">Filter by Society</label>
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

<?php if (empty($winners)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-trophy fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No winners announced yet</h5>
            <p class="text-muted">Check back after game events are completed</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($winners as $event): ?>
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-0"><i class="fas fa-trophy me-2"></i><?= htmlspecialchars($event['title']) ?></h5>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge bg-light text-primary"><?= htmlspecialchars($event['society_name']) ?></span>
                                <span class="badge bg-light text-primary"><?= formatDate($event['event_date']) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($event['winners'] as $winner): ?>
                                <div class="col-md-4">
                                    <div class="winner-card placement-<?= $winner['placement'] ?>">
                                        <div class="winner-badge">
                                            <?php if ($winner['placement'] == 1): ?>
                                                <i class="fas fa-medal" style="color: gold;"></i>
                                            <?php elseif ($winner['placement'] == 2): ?>
                                                <i class="fas fa-medal" style="color: silver;"></i>
                                            <?php elseif ($winner['placement'] == 3): ?>
                                                <i class="fas fa-medal" style="color: #cd7f32;"></i>
                                            <?php else: ?>
                                                <i class="fas fa-award"></i>
                                            <?php endif; ?>
                                            <h4 class="mt-2">
                                                <?php if ($winner['placement'] == 1): ?>
                                                    1st Place
                                                <?php elseif ($winner['placement'] == 2): ?>
                                                    2nd Place
                                                <?php elseif ($winner['placement'] == 3): ?>
                                                    3rd Place
                                                <?php else: ?>
                                                    Position <?= $winner['placement'] ?>
                                                <?php endif; ?>
                                            </h4>
                                        </div>
                                        <div class="winner-info">
                                            <?php if ($winner['team_name']): ?>
                                                <h5><i class="fas fa-users me-2"></i><?= htmlspecialchars($winner['team_name']) ?></h5>
                                            <?php elseif ($winner['student_name']): ?>
                                                <h5><i class="fas fa-user me-2"></i><?= htmlspecialchars($winner['student_name']) ?></h5>
                                            <?php endif; ?>
                                            <?php if ($winner['award_title']): ?>
                                                <p class="text-muted mb-0"><?= htmlspecialchars($winner['award_title']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<style>
.winner-card {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
}
.winner-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}
.winner-badge i {
    font-size: 3rem;
}
.winner-card.placement-1 {
    border-color: gold;
    background: linear-gradient(135deg, #fff9e6 0%, #fff 100%);
}
.winner-card.placement-2 {
    border-color: silver;
    background: linear-gradient(135deg, #f5f5f5 0%, #fff 100%);
}
.winner-card.placement-3 {
    border-color: #cd7f32;
    background: linear-gradient(135deg, #fff4e6 0%, #fff 100%);
}
</style>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>