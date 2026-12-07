<?php
define('ACCESS_ALLOWED', true);

// Detect which app is calling
$is_app1 = strpos($_SERVER['SCRIPT_FILENAME'], 'app1_admin_president') !== false;
$is_app2 = strpos($_SERVER['SCRIPT_FILENAME'], 'app2_student_member') !== false;

if ($is_app1) {
    require_once __DIR__ . '/../app1_admin_president/config_app.php';
} elseif ($is_app2) {
    require_once dirname(__DIR__) . '/config_app.php';
}

requireLogin();

$user_type = getUserType();
$user_id = getUserId();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $result = updateProfile($user_type, $user_id, $_POST, $_FILES);
    
    if ($result['success']) {
        $success = $result['message'];
        $_SESSION['user_name'] = $_POST['name'];
    } else {
        $errors = $result['errors'] ?? [$result['error']];
    }
}

$profile = getUserProfile($user_type, $user_id);

$page_title = 'My Profile';
$show_sidebar = true;

if ($is_app1) {
    include __DIR__ . '/../app1_admin_president/includes/header.php';
} else {
    include dirname(__DIR__) . '/includes/header.php';
}
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-user me-2"></i>My Profile</h1>
    <p class="text-muted">Manage your personal information</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                <div class="profile-image-wrapper mb-3">
                    <?php if (!empty($profile['profile_image'])): ?>
                        <img src="<?= getAppPath($profile['profile_image']) ?>" alt="Profile" class="rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
                    <?php else: ?>
                        <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 150px; height: 150px; font-size: 4rem;">
                            <?= strtoupper(substr($profile['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <h4><?= htmlspecialchars($profile['name']) ?></h4>
                <p class="text-muted"><?= ucfirst($user_type) ?></p>
                <?php if (isset($profile['society_name'])): ?>
                    <p class="text-muted"><i class="fas fa-building me-1"></i><?= htmlspecialchars($profile['society_name']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Update Profile</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($profile['name']) ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email (Cannot be changed)</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($profile['email']) ?>" disabled>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone_number" value="<?= htmlspecialchars($profile['phone_number']) ?>" placeholder="+92-300-1234567">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="profile_image" accept="image/*">
                        <small class="text-muted">Max 5MB (JPEG, PNG, GIF)</small>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
if ($is_app1) {
    include __DIR__ . '/../app1_admin_president/includes/footer.php';
} else {
    include dirname(__DIR__) . '/includes/footer.php';
}
?>