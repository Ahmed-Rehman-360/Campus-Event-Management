<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $result = studentSignup($_POST, $_FILES);
    
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $errors = $result['errors'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .signup-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            margin: 0 auto;
        }
        .signup-header {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
            border-radius: 20px 20px 0 0;
        }
        .signup-header i { font-size: 3rem; margin-bottom: 15px; }
        .signup-body { padding: 40px 30px; }
        .form-control { border: 2px solid #e2e8f0; border-radius: 10px; padding: 12px 15px; }
        .btn-signup {
            width: 100%;
            padding: 14px;
            font-weight: 600;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            border: none;
            color: white;
        }
    </style>
</head>
<body>
    <div class="signup-card">
        <div class="signup-header">
            <i class="fas fa-user-plus"></i>
            <h2>Student Registration</h2>
        </div>
        <div class="signup-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong><i class="fas fa-exclamation-circle me-2"></i>Errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    <div class="mt-3"><a href="<?= getAppPath('login.php') ?>" class="btn btn-sm btn-success">Login Now</a></div>
                </div>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="name" value="<?= $_POST['name'] ?? '' ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" value="<?= $_POST['email'] ?? '' ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Registration Number *</label>
                            <input type="text" class="form-control" name="registration_number" placeholder="FA21-BCS-001" value="<?= $_POST['registration_number'] ?? '' ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" class="form-control" name="phone_number" placeholder="+92-300-1234567" value="<?= $_POST['phone_number'] ?? '' ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" class="form-control" name="password" required>
                            <small class="text-muted">Min. 8 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Student Card *</label>
                        <input type="file" class="form-control" name="student_card" accept="image/*" required>
                        <small class="text-muted">JPEG, PNG, GIF (Max 5MB)</small>
                    </div>
                    <button type="submit" name="signup" class="btn btn-signup">
                        <i class="fas fa-user-plus me-2"></i>Register
                    </button>
                </form>
                <div class="text-center mt-4 pt-3" style="border-top: 1px solid #e2e8f0;">
                    <a href="<?= getAppPath('login.php') ?>" style="color: #2563eb; font-weight: 600;">Already have an account? Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>