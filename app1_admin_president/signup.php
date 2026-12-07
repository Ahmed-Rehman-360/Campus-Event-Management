<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $result = presidentSignup($_POST, $_FILES);
    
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
    <title>President Signup - Campus Event Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --dark-bg: #0f172a;
            --card-bg: #ffffff;
            --text-primary: #1e293b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .signup-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .signup-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .signup-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }

        .signup-header i {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .signup-header h2 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .signup-body {
            padding: 40px 30px;
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .btn-signup {
            width: 100%;
            padding: 14px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .btn-signup:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        .file-upload-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-upload-input {
            font-size: 100px;
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-upload-btn {
            border: 2px dashed var(--border-color);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-upload-btn:hover {
            border-color: var(--primary-color);
            background: rgba(37, 99, 235, 0.05);
        }

        .file-selected {
            color: var(--primary-color);
            font-weight: 600;
            margin-top: 10px;
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--border-color);
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .signup-body { padding: 30px 20px; }
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="signup-card">
            <div class="signup-header">
                <i class="fas fa-user-plus"></i>
                <h2>President Registration</h2>
                <p>Join as a Society President</p>
            </div>

            <div class="signup-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($success) ?>
                        <div class="mt-3">
                            <a href="login.php" class="btn btn-sm btn-success">Go to Login</a>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" enctype="multipart/form-data" id="signupForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="name">
                                    <i class="fas fa-user me-1"></i>Full Name *
                                </label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?= $_POST['name'] ?? '' ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="society_name">
                                    <i class="fas fa-users me-1"></i>Society Name *
                                </label>
                                <input type="text" class="form-control" id="society_name" name="society_name" 
                                       value="<?= $_POST['society_name'] ?? '' ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">
                                <i class="fas fa-envelope me-1"></i>Email Address *
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= $_POST['email'] ?? '' ?>" required>
                            <small class="text-muted">Must be a valid CUI email</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="registration_number">
                                    <i class="fas fa-id-card me-1"></i>Registration Number *
                                </label>
                                <input type="text" class="form-control" id="registration_number" 
                                       name="registration_number" placeholder="FA21-BCS-001"
                                       value="<?= $_POST['registration_number'] ?? '' ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="phone_number">
                                    <i class="fas fa-phone me-1"></i>Phone Number *
                                </label>
                                <input type="text" class="form-control" id="phone_number" 
                                       name="phone_number" placeholder="+92-300-1234567"
                                       value="<?= $_POST['phone_number'] ?? '' ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="password">
                                    <i class="fas fa-lock me-1"></i>Password *
                                </label>
                                <input type="password" class="form-control" id="password" 
                                       name="password" required>
                                <small class="text-muted">Min. 8 characters</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="confirm_password">
                                    <i class="fas fa-lock me-1"></i>Confirm Password *
                                </label>
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-id-badge me-1"></i>Society Card *
                            </label>
                            <div class="file-upload-wrapper">
                                <input type="file" class="file-upload-input" id="society_card" 
                                       name="society_card" accept="image/*" required>
                                <div class="file-upload-btn">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                    <p class="mb-0 mt-2">Click to upload society card</p>
                                    <small class="text-muted">JPEG, PNG, GIF (Max 5MB)</small>
                                </div>
                            </div>
                            <div id="society_card_name" class="file-selected"></div>
                        </div>

                        <button type="submit" name="signup" class="btn btn-signup">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </button>
                    </form>

                    <div class="login-link">
                        <p class="mb-0">Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload display
        document.getElementById('society_card').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || '';
            const display = document.getElementById('society_card_name');
            if (fileName) {
                display.innerHTML = `<i class="fas fa-check-circle text-success"></i> ${fileName}`;
            } else {
                display.innerHTML = '';
            }
        });

        // Form validation
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
    </script>
</body>
</html>