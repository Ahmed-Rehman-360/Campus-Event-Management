<?php
define('ACCESS_ALLOWED', true);
require_once 'config_app.php';

requireLogin();
checkUserType(['member']);

$member_id = getUserId();
$errors = [];
$success = '';

// Get current member data
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT sm.*, p.society_name 
    FROM society_members sm
    JOIN presidents p ON sm.president_id = p.president_id
    WHERE sm.member_id = ?
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get current availability
$stmt = $conn->prepare("
    SELECT day_of_week, slot_number 
    FROM member_availability 
    WHERE member_id = ?
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$current_slots = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $current_slots[] = $row['day_of_week'] . '_' . $row['slot_number'];
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_timetable'])) {
    $new_slots = $_POST['available_slots'] ?? [];
    $timetable_updated = false;
    
    // Handle timetable image upload if provided
    if (isset($_FILES['timetable']) && $_FILES['timetable']['error'] === UPLOAD_ERR_OK) {
        $fileInfo = $_FILES['timetable'];
        
        if ($fileInfo['size'] > MAX_FILE_SIZE) {
            $errors[] = 'Timetable file size exceeds 5MB';
        } elseif (!in_array($fileInfo['type'], ALLOWED_IMAGE_TYPES)) {
            $errors[] = 'Timetable must be an image (JPEG, PNG, GIF)';
        } else {
            $uploadDir = UPLOAD_VERIFICATION_DIR . $member_id . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileExtension = pathinfo($fileInfo['name'], PATHINFO_EXTENSION);
            $fileName = 'timetable_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;
            $dbPath = '/uploads/verification/' . $member_id . '/' . $fileName;
            
            if (move_uploaded_file($fileInfo['tmp_name'], $filePath)) {
                $updateStmt = $conn->prepare("UPDATE society_members SET timetable_image_path = ? WHERE member_id = ?");
                $updateStmt->bind_param("si", $dbPath, $member_id);
                $updateStmt->execute();
                $updateStmt->close();
                $timetable_updated = true;
            } else {
                $errors[] = 'Failed to upload timetable image';
            }
        }
    }
    
    if (empty($errors)) {
        // Delete old availability
        $deleteStmt = $conn->prepare("DELETE FROM member_availability WHERE member_id = ?");
        $deleteStmt->bind_param("i", $member_id);
        $deleteStmt->execute();
        $deleteStmt->close();
        
        // Insert new availability
        global $SLOT_TIMINGS;
        $availStmt = $conn->prepare("INSERT INTO member_availability (member_id, day_of_week, slot_number, slot_start_time, slot_end_time) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($new_slots as $slotKey) {
            list($day, $slotNum) = explode('_', $slotKey);
            $slotNum = (int)$slotNum;
            
            if (isset($SLOT_TIMINGS[$slotNum])) {
                $availStmt->bind_param("isiss", $member_id, $day, $slotNum, 
                    $SLOT_TIMINGS[$slotNum]['start'], $SLOT_TIMINGS[$slotNum]['end']);
                $availStmt->execute();
            }
        }
        $availStmt->close();
        
        // Update approval status to pending (requires re-approval)
        $updateStmt = $conn->prepare("UPDATE society_members SET approval_status = 'pending' WHERE member_id = ?");
        $updateStmt->bind_param("i", $member_id);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Notify president
        createNotification('president', $member['president_id'], 'Timetable Updated', 
            "{$member['name']} has updated their timetable/availability. Please review and approve.", 'member', $member_id);
        
        logActivity('member', $member_id, 'update_timetable');
        
        $success = 'Timetable and availability updated successfully. Your account is now pending re-approval by the president.';
        $current_slots = $new_slots;
    }
}

global $SLOT_TIMINGS;

$page_title = 'Update Timetable';
$show_sidebar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title"><i class="fas fa-calendar-week me-2"></i>Update Timetable</h1>
            <p class="text-muted">Update your weekly availability</p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="<?= getAppPath('dashboard.php') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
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
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Weekly Availability</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Important:</strong> Select all slots when you are free. Updating your timetable will require re-approval from your society president.
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Upload New Timetable Image (Optional)</label>
                        <input type="file" class="form-control" name="timetable" accept="image/*">
                        <small class="text-muted">Max 5MB (JPEG, PNG, GIF)</small>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Select Your Free Slots</label>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Day</th>
                                        <?php foreach($SLOT_TIMINGS as $num => $slot): ?>
                                            <th class="text-center">
                                                Slot <?= $num ?><br>
                                                <small><?= substr($slot['start'], 0, 5) ?></small>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day): ?>
                                        <tr>
                                            <td><strong><?= $day ?></strong></td>
                                            <?php foreach($SLOT_TIMINGS as $num => $slot): ?>
                                                <?php 
                                                $slotKey = $day . '_' . $num;
                                                $isChecked = in_array($slotKey, $current_slots);
                                                ?>
                                                <td class="text-center">
                                                    <div class="form-check d-inline-block">
                                                        <input type="checkbox" 
                                                               class="form-check-input" 
                                                               id="<?= $slotKey ?>" 
                                                               name="available_slots[]" 
                                                               value="<?= $slotKey ?>"
                                                               <?= $isChecked ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="<?= $slotKey ?>">
                                                            <i class="fas fa-check"></i>
                                                        </label>
                                                    </div>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?= getAppPath('dashboard.php') ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" name="update_timetable" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Timetable
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Current Timetable</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($member['timetable_image_path'])): ?>
                    <img src="<?= getAppPath($member['timetable_image_path']) ?>" 
                         alt="Current Timetable" 
                         class="img-fluid rounded">
                <?php else: ?>
                    <p class="text-muted text-center">No timetable uploaded</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Society:</strong> <?= htmlspecialchars($member['society_name']) ?></p>
                <p><strong>Current Status:</strong> 
                    <span class="badge bg-<?= $member['approval_status'] === 'approved' ? 'success' : 'warning' ?>">
                        <?= ucfirst($member['approval_status']) ?>
                    </span>
                </p>
                <hr>
                <p class="text-muted small mb-0">
                    <i class="fas fa-info-circle me-1"></i>
                    Updating your timetable will change your status to "Pending" until the president approves the changes.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
.form-check-input {
    width: 1.5rem;
    height: 1.5rem;
    cursor: pointer;
}
.form-check-label {
    cursor: pointer;
    margin-left: 0.25rem;
}
.table td {
    vertical-align: middle;
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>