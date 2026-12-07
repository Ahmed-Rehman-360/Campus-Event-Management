<?php
/**
 * President - Manage Designations
 * Add and manage society member designations
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();

// Handle add designation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_designation'])) {
    $designation_name = sanitizeInput($_POST['designation_name']);
    $result = addDesignation($president_id, $designation_name);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['error'];
    }
    redirectTo(getAppPath('/president/designations.php'));
}

// Get all designations
$designations = getSocietyDesignations($president_id);

// Page configuration
$page_title = 'Manage Designations';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-user-tag me-2"></i>Manage Designations
            </h1>
            <p class="text-muted">Define roles and positions in your society</p>
        </div>
        <div class="col-md-6 text-md-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDesignationModal">
                <i class="fas fa-plus-circle me-2"></i>Add Designation
            </button>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Designations List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Current Designations</h5>
            </div>
            <div class="card-body">
                <?php if (empty($designations)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-tag fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">No designations yet</h5>
                        <p class="text-muted">Add designations for your society members</p>
                        <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addDesignationModal">
                            <i class="fas fa-plus-circle me-2"></i>Add First Designation
                        </button>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($designations as $designation): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <i class="fas fa-tag text-primary me-2"></i>
                                        <?= htmlspecialchars($designation['designation_name']) ?>
                                    </h6>
                                    <small class="text-muted">
                                        Added on <?= formatDate($designation['created_at']) ?>
                                    </small>
                                </div>
                                <span class="badge bg-info">Active</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Info Card -->
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-info-circle text-info me-2"></i>
                    About Designations
                </h5>
                <p class="card-text">
                    Designations help organize your society members by their roles and responsibilities.
                </p>
                
                <h6 class="mt-3">Common Designations:</h6>
                <ul class="small">
                    <li>General Secretary</li>
                    <li>Vice President</li>
                    <li>Event Coordinator</li>
                    <li>Technical Lead</li>
                    <li>Media Manager</li>
                    <li>Finance Head</li>
                    <li>Security Team</li>
                    <li>General Member</li>
                </ul>
                
                <div class="alert alert-warning mt-3 mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <small>Members will select these designations during signup</small>
                </div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="card mt-4">
            <div class="card-body text-center">
                <h2 class="text-primary mb-0"><?= count($designations) ?></h2>
                <p class="text-muted mb-0">Total Designations</p>
            </div>
        </div>
    </div>
</div>

<!-- Add Designation Modal -->
<div class="modal fade" id="addDesignationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>Add New Designation
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="designation_name" class="form-label">Designation Name *</label>
                        <input type="text" 
                               class="form-control" 
                               id="designation_name" 
                               name="designation_name" 
                               placeholder="e.g., General Secretary"
                               required
                               minlength="2">
                        <div class="form-text">
                            Enter a clear and descriptive designation name
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-lightbulb me-2"></i>
                        <small>Choose names that clearly describe the role in your society</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_designation" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>Add Designation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>