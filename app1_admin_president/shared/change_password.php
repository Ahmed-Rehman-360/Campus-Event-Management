<?php
/**
 * Shared - Change Password
 * Update user password (Admin & President)
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['admin', 'president']);

$user_type = getUserType();
$user_id = getUserId();
$errors = [];

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $result = changePassword($user_type, $user_id, $current_password, $new_password, $confirm_password);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        redirectTo(getAppPath('/campus_event_management/app1_admin_president/shared/profile.php'));
    } else {
        $errors = $result['errors'];
    }
}

// Page configuration
$page_title = 'Change Password';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-key me-2"></i>Change Password
            </h1>
            <p class="text-muted">Update your account password</p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('/shared/profile.php') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Profile
            </a>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Password Requirements:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Minimum 8 characters long</li>
                        <li>Should be different from your current password</li>
                        <li>Use a combination of letters, numbers, and special characters for better security</li>
                    </ul>
                </div>
                
                <form method="POST" id="changePasswordForm" class="needs-validation" novalidate>
                    <div class="mb-4">
                        <label for="current_password" class="form-label required">Current Password</label>
                        <div class="input-group">
                            <input type="password" 
                                   class="form-control" 
                                   id="current_password" 
                                   name="current_password" 
                                   required>
                            <button class="btn btn-outline-secondary" 
                                    type="button" 
                                    onclick="togglePassword('current_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">Please enter your current password.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="new_password" class="form-label required">New Password</label>
                        <div class="input-group">
                            <input type="password" 
                                   class="form-control" 
                                   id="new_password" 
                                   name="new_password" 
                                   minlength="8"
                                   required>
                            <button class="btn btn-outline-secondary" 
                                    type="button" 
                                    onclick="togglePassword('new_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">Password must be at least 8 characters.</div>
                        <div class="form-text">
                            <div id="passwordStrength"></div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label required">Confirm New Password</label>
                        <div class="input-group">
                            <input type="password" 
                                   class="form-control" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   required>
                            <button class="btn btn-outline-secondary" 
                                    type="button" 
                                    onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback" id="confirmFeedback">Passwords do not match.</div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" name="change_password" class="btn btn-primary btn-lg">
                            <i class="fas fa-key me-2"></i>Change Password
                        </button>
                        <a href="<?= getAppPath('/shared/profile.php') ?>" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.required::after {
    content: " *";
    color: var(--danger-color);
}

.password-strength {
    height: 5px;
    border-radius: 3px;
    margin-top: 5px;
    transition: all 0.3s ease;
}

.strength-weak { background: #ef4444; width: 33%; }
.strength-medium { background: #f59e0b; width: 66%; }
.strength-strong { background: #10b981; width: 100%; }
</style>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const btn = field.nextElementSibling;
    const icon = btn.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password strength indicator
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strengthDiv = document.getElementById('passwordStrength');
    
    if (password.length === 0) {
        strengthDiv.innerHTML = '';
        return;
    }
    
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/\d/)) strength++;
    if (password.match(/[^a-zA-Z\d]/)) strength++;
    
    let strengthClass = '';
    let strengthText = '';
    
    if (strength <= 2) {
        strengthClass = 'strength-weak';
        strengthText = 'Weak';
    } else if (strength === 3) {
        strengthClass = 'strength-medium';
        strengthText = 'Medium';
    } else {
        strengthClass = 'strength-strong';
        strengthText = 'Strong';
    }
    
    strengthDiv.innerHTML = `
        <small class="text-muted">Password Strength: ${strengthText}</small>
        <div class="password-strength ${strengthClass}"></div>
    `;
});

// Confirm password validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    const feedback = document.getElementById('confirmFeedback');
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
        feedback.textContent = 'Passwords do not match';
    } else {
        this.setCustomValidity('');
        feedback.textContent = '';
    }
});

// Form validation
(function() {
    'use strict';
    const form = document.getElementById('changePasswordForm');
    
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    }, false);
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>