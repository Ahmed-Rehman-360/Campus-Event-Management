<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

$errors = [];
$success = '';

// Get approved presidents for society selection
$conn = getDBConnection();
$presidents = $conn->query("SELECT president_id, name, society_name FROM presidents WHERE approval_status = 'approved' ORDER BY society_name")->fetch_all(MYSQLI_ASSOC);

// Get designations via AJAX
if (isset($_GET['get_designations']) && isset($_GET['president_id'])) {
    header('Content-Type: application/json');
    $pid = (int)$_GET['president_id'];
    $designations = getSocietyDesignations($pid);
    echo json_encode($designations);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $_POST['available_slots'] = $_POST['available_slots'] ?? [];
    $result = societyMemberSignup($_POST, $_FILES);
    
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $errors = $result['errors'];
    }
}

global $SLOT_TIMINGS;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Society Member Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 40px 20px; }
        .signup-card { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); max-width: 800px; margin: 0 auto; }
        .signup-header { background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); padding: 40px 30px; text-align: center; color: white; border-radius: 20px 20px 0 0; }
        .signup-header i { font-size: 3rem; margin-bottom: 15px; }
        .signup-body { padding: 40px 30px; }
        .form-control, .form-select { border: 2px solid #e2e8f0; border-radius: 10px; padding: 12px 15px; }
        .btn-signup { width: 100%; padding: 14px; font-weight: 600; border-radius: 10px; background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); border: none; color: white; }
        .slot-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
        .slot-cell { border: 2px solid #e2e8f0; padding: 10px; text-align: center; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .slot-cell:hover { border-color: #2563eb; }
        .slot-cell input[type="checkbox"] { display: none; }
        .slot-cell input[type="checkbox"]:checked + label { background: #2563eb; color: white; }
        .slot-cell label { margin: 0; cursor: pointer; display: block; }
    </style>
</head>
<body>
    <div class="signup-card">
        <div class="signup-header">
            <i class="fas fa-users"></i>
            <h2>Society Member Registration</h2>
        </div>
        <div class="signup-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    <div class="mt-3"><a href="<?= getAppPath('login.php') ?>" class="btn btn-sm btn-success">Login</a></div>
                </div>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data" id="memberSignupForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Registration Number *</label>
                            <input type="text" class="form-control" name="registration_number" placeholder="FA21-BCS-001" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone *</label>
                            <input type="text" class="form-control" name="phone_number" placeholder="+92-300-1234567" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Society *</label>
                            <select class="form-select" name="president_id" id="presidentSelect" required>
                                <option value="">Select Society</option>
                                <?php foreach ($presidents as $p): ?>
                                    <option value="<?= $p['president_id'] ?>"><?= htmlspecialchars($p['society_name']) ?> (<?= htmlspecialchars($p['name']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Designation *</label>
                            <select class="form-select" name="designation_id" id="designationSelect" required disabled>
                                <option value="">Select society first</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Student Card *</label>
                        <input type="file" class="form-control" name="student_card" accept="image/*" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Timetable Image *</label>
                        <input type="file" class="form-control" name="timetable" accept="image/*" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Weekly Availability * <small>(Select your free slots)</small></label>
                        <table class="table table-bordered">
                            <thead><tr><th>Day</th><?php foreach($SLOT_TIMINGS as $num => $slot): ?><th>Slot <?= $num ?><br><small><?= $slot['start'] ?></small></th><?php endforeach; ?></tr></thead>
                            <tbody>
                                <?php foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day): ?>
                                    <tr>
                                        <td><strong><?= $day ?></strong></td>
                                        <?php foreach($SLOT_TIMINGS as $num => $slot): ?>
                                            <td class="text-center">
                                                <input type="checkbox" id="<?= $day ?>_<?= $num ?>" name="available_slots[]" value="<?= $day ?>_<?= $num ?>">
                                                <label for="<?= $day ?>_<?= $num ?>" class="form-check-label" style="cursor:pointer;">
                                                    <i class="fas fa-check"></i>
                                                </label>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" name="signup" class="btn btn-signup">
                        <i class="fas fa-user-plus me-2"></i>Register
                    </button>
                </form>
                <div class="text-center mt-4 pt-3" style="border-top: 1px solid #e2e8f0;">
                    <a href="<?= getAppPath('login.php') ?>" style="color: #2563eb; font-weight: 600;">Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        document.getElementById('presidentSelect').addEventListener('change', function() {
            const pid = this.value;
            const designationSelect = document.getElementById('designationSelect');
            
            if (!pid) {
                designationSelect.disabled = true;
                designationSelect.innerHTML = '<option value="">Select society first</option>';
                return;
            }
            
            fetch(`<?= getAppPath('member_signup.php') ?>?get_designations=1&president_id=${pid}`)
                .then(r => r.json())
                .then(data => {
                    designationSelect.disabled = false;
                    designationSelect.innerHTML = '<option value="">Select Designation</option>' +
                        data.map(d => `<option value="${d.designation_id}">${d.designation_name}</option>`).join('');
                });
        });
    </script>
</body>
</html>