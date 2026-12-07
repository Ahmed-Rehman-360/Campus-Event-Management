<?php
define('ACCESS_ALLOWED', true);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $result = changePassword($user_type, $user_id, $current, $new, $confirm);
    
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $errors = $result['errors'];
    }
}

$page_title = 'Change Password';
$show_sidebar = true;

if ($is_app1) {
    include __DIR__ . '/../app1_admin_president/includes/header.php';
} else {
    include dirname(__DIR__) . '/includes/header.php';
}
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-key me-2"></i>Change Password</h1>
    <p class="text-muted">Update your account password</p>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" class="form-control" name="new_password" required>
                        <small class="text-muted">Minimum 8 characters</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary">
                        <i class="fas fa-key me-2"></i>Change Password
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