<?php
/**
 * Admin - All Presidents
 * View all approved society presidents
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin']);

// Get all approved presidents
$conn = getDBConnection();
$stmt = $conn->query("
    SELECT p.*, 
    (SELECT COUNT(*) FROM events WHERE president_id = p.president_id) as total_events,
    (SELECT COUNT(*) FROM events WHERE president_id = p.president_id AND approval_status = 'approved') as approved_events,
    (SELECT COUNT(*) FROM society_members WHERE president_id = p.president_id AND approval_status = 'approved') as total_members
    FROM presidents p
    WHERE p.approval_status = 'approved'
    ORDER BY p.society_name ASC
");
$presidents = $stmt->fetch_all(MYSQLI_ASSOC);

// Page configuration
$page_title = 'All Presidents';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-user-tie me-2"></i>All Presidents
            </h1>
            <p class="text-muted">View all society presidents</p>
        </div>
        <div class="col-md-6 text-md-end">
            <span class="badge bg-primary fs-6 px-3 py-2">
                Total: <?= count($presidents) ?>
            </span>
        </div>
    </div>
</div>

<!-- Presidents List -->
<div class="card">
    <div class="card-body">
        <?php if (empty($presidents)): ?>
            <div class="text-center py-5">
                <i class="fas fa-user-tie fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No approved presidents yet</h5>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($presidents as $president): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-start mb-3">
                                    <div class="flex-shrink-0">
                                        <?php if (!empty($president['profile_image'])): ?>
                                            <img src="<?= getAppPath($president['profile_image']) ?>" 
                                                 alt="Profile" 
                                                 class="rounded-circle" 
                                                 style="width: 60px; height: 60px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 60px; font-size: 1.5rem;">
                                                <?= strtoupper(substr($president['name'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="mb-1"><?= htmlspecialchars($president['name']) ?></h5>
                                        <p class="text-primary mb-0">
                                            <i class="fas fa-building me-1"></i>
                                            <strong><?= htmlspecialchars($president['society_name']) ?></strong>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-envelope me-1"></i>
                                        <?= htmlspecialchars($president['email']) ?>
                                    </small>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-id-card me-1"></i>
                                        <?= htmlspecialchars($president['registration_number']) ?>
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-phone me-1"></i>
                                        <?= htmlspecialchars($president['phone_number']) ?>
                                    </small>
                                </div>
                                
                                <hr>
                                
                                <div class="row text-center g-3">
                                    <div class="col-4">
                                        <div class="stat-mini">
                                            <h4 class="text-primary mb-0"><?= $president['total_events'] ?></h4>
                                            <small class="text-muted">Events</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="stat-mini">
                                            <h4 class="text-success mb-0"><?= $president['approved_events'] ?></h4>
                                            <small class="text-muted">Approved</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="stat-mini">
                                            <h4 class="text-info mb-0"><?= $president['total_members'] ?></h4>
                                            <small class="text-muted">Members</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <button class="btn btn-sm btn-outline-primary w-100" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#presidentModal<?= $president['president_id'] ?>">
                                        <i class="fas fa-eye me-1"></i>View Details
                                    </button>
                                </div>
                            </div>
                            <div class="card-footer text-muted">
                                <small>
                                    <i class="fas fa-calendar me-1"></i>
                                    Joined: <?= formatDate($president['created_at']) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- President Details Modal -->
                    <div class="modal fade" id="presidentModal<?= $president['president_id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">President Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Name:</strong> <?= htmlspecialchars($president['name']) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Society:</strong> <?= htmlspecialchars($president['society_name']) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Email:</strong> <?= htmlspecialchars($president['email']) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Phone:</strong> <?= htmlspecialchars($president['phone_number']) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Registration No.:</strong> <?= htmlspecialchars($president['registration_number']) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Approved:</strong> <?= formatDate($president['approved_at']) ?>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($president['society_card_path'])): ?>
                                        <div class="mt-3">
                                            <strong>Society Card:</strong>
                                            <img src="<?= getAppPath($president['society_card_path']) ?>" 
                                                 alt="Society Card" 
                                                 class="img-fluid rounded mt-2">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <hr>
                                    
                                    <h6 class="mt-3">Statistics:</h6>
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <h3 class="text-primary"><?= $president['total_events'] ?></h3>
                                            <p class="text-muted">Total Events</p>
                                        </div>
                                        <div class="col-4">
                                            <h3 class="text-success"><?= $president['approved_events'] ?></h3>
                                            <p class="text-muted">Approved Events</p>
                                        </div>
                                        <div class="col-4">
                                            <h3 class="text-info"><?= $president['total_members'] ?></h3>
                                            <p class="text-muted">Society Members</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.stat-mini h4 {
    font-size: 1.5rem;
    font-weight: 700;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>