<?php
/**
 * Shared - User Profile
 * View and update user profile (Admin & President)
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin', 'president']);

$user_type = getUserType();
$user_id = getUserId();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $result = updateProfile($user_type, $user_id, $_POST, $_FILES);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        $_SESSION['user_name'] = $_POST['name']; // Update session name
        redirectTo(getAppPath('/shared/profile.php'));
    } else {
        $_SESSION['error_message'] = $result['error'];
    }
}

// Get user profile
$profile = getUserProfile($user_type, $user_id);

// Page configuration
$page_title = 'My Profile';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <h1 class="page-title">
        <i class="fas fa-user me-2"></i>My Profile
    </h1>
    <p class="text-muted">Manage your personal information</p>
</div>

<div class="row">
    <div class="col-lg-4">
        <!-- Profile Card -->
        <div class="card text-center">
            <div class="card-body">
                <div class="profile-avatar mb-3">
                    <?php if (!empty($profile['profile_image'])): ?>
                        <img src="<?= getAppPath($profile['profile_image']) ?>" 
                             alt="Profile" 
                             class="rounded-circle" 
                             style="width: 150px; height: 150px; object-fit: cover;">
                    <?php else: ?>
                        <div class="rounded-circle bg-primary text-white mx-auto d-flex align-items-center justify-content-center" 
                             style="width: 150px; height: 150px; font-size: 4rem;">
                            <?= strtoupper(substr($profile['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h4><?= htmlspecialchars($profile['name']) ?></h4>
                <p class="text-muted mb-3">
                    <span class="badge bg-primary"><?= ucfirst($user_type) ?></span>
                    <?php if ($user_type === 'president'): ?>
                        <br>
                        <span class="badge bg-info mt-2"><?= htmlspecialchars($profile['society_name']) ?></span>
                    <?php endif; ?>
                </p>
                
                <div class="text-start">
                    <p class="mb-2">
                        <i class="fas fa-envelope text-primary me-2"></i>
                        <?= htmlspecialchars($profile['email']) ?>
                    </p>
                    <?php if (!empty($profile['phone_number'])): ?>
                        <p class="mb-2">
                            <i class="fas fa-phone text-primary me-2"></i>
                            <?= htmlspecialchars($profile['phone_number']) ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($profile['registration_number'])): ?>
                        <p class="mb-2">
                            <i class="fas fa-id-card text-primary me-2"></i>
                            <?= htmlspecialchars($profile['registration_number']) ?>
                        </p>
                    <?php endif; ?>
                </div>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <a href="<?= getAppPath('/shared/change_password.php') ?>" class="btn btn-outline-primary">
                        <i class="fas fa-key me-2"></i>Change Password
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <!-- Edit Profile Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit me-2"></i>Edit Profile
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?= htmlspecialchars($profile['name']) ?>"
                                   required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   value="<?= htmlspecialchars($profile['email']) ?>"
                                   disabled>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="phone_number" 
                                   name="phone_number" 
                                   value="<?= htmlspecialchars($profile['phone_number'] ?? '') ?>"
                                   placeholder="+92-300-1234567">
                        </div>
                        
                        <?php if ($user_type === 'president'): ?>
                            <div class="col-md-6">
                                <label for="society_name" class="form-label">Society Name</label>
                                <input type="text" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($profile['society_name']) ?>"
                                       disabled>
                                <small class="text-muted">Society name cannot be changed</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-4">
                        <label for="profile_image" class="form-label">Profile Picture</label>
                        <input type="file" 
                               class="form-control" 
                               id="profile_image" 
                               name="profile_image" 
                               accept="image/*">
                        <small class="text-muted">Leave empty to keep current picture</small>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>