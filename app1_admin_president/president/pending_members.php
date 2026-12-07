<?php
/**
 * President - Pending Members
 * Approve or reject society member signups
 */

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_member'])) {
        $member_id = (int)$_POST['member_id'];
        $result = approveMember($president_id, $member_id);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
    }
    
    if (isset($_POST['reject_member'])) {
        $member_id = (int)$_POST['member_id'];
        $reason = sanitizeInput($_POST['rejection_reason'] ?? '');
        $result = rejectMember($president_id, $member_id, $reason);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
    }
    
    redirectTo(getAppPath('/president/pending_members.php'));
}

// Get pending members
$pending_members = getPendingMemberSignups($president_id);

// Page configuration
$page_title = 'Pending Member Approvals';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-user-clock me-2"></i>Pending Member Approvals
            </h1>
            <p class="text-muted">Review and approve member signup requests</p>
        </div>
        <div class="col-md-6 text-md-end">
            <span class="badge bg-warning fs-6 px-3 py-2">
                <?= count($pending_members) ?> Pending
            </span>
        </div>
    </div>
</div>

<!-- Pending Members List -->
<div class="card">
    <div class="card-body">
        <?php if (empty($pending_members)): ?>
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                <h5 class="text-muted">No pending member requests</h5>
                <p class="text-muted">All member requests have been reviewed!</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($pending_members as $member): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="mb-0"><?= htmlspecialchars($member['name']) ?></h5>
                                    <span class="badge bg-warning">Pending</span>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-envelope me-1"></i>
                                        <?= htmlspecialchars($member['email']) ?>
                                    </small>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-id-card me-1"></i>
                                        <?= htmlspecialchars($member['registration_number']) ?>
                                    </small>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-phone me-1"></i>
                                        <?= htmlspecialchars($member['phone_number']) ?>
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <span class="badge bg-info">
                                        <?= htmlspecialchars($member['designation_name']) ?>
                                    </span>
                                </div>
                                
                                <div class="mb-3">
                                    <button class="btn btn-sm btn-outline-info w-100 mb-2" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewMemberModal<?= $member['member_id'] ?>">
                                        <i class="fas fa-eye me-1"></i>View Details & Documents
                                    </button>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button class="btn btn-success" 
                                            onclick="approveMember(<?= $member['member_id'] ?>, '<?= htmlspecialchars($member['name']) ?>')">
                                        <i class="fas fa-check me-1"></i>Approve
                                    </button>
                                    <button class="btn btn-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#rejectModal<?= $member['member_id'] ?>">
                                        <i class="fas fa-times me-1"></i>Reject
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- View Member Details Modal -->
                    <div class="modal fade" id="viewMemberModal<?= $member['member_id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Member Details - <?= htmlspecialchars($member['name']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Name:</strong> <?= htmlspecialchars($member['name']) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Email:</strong> <?= htmlspecialchars($member['email']) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Registration No.:</strong> <?= htmlspecialchars($member['registration_number']) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Phone:</strong> <?= htmlspecialchars($member['phone_number']) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Designation:</strong> <?= htmlspecialchars($member['designation_name']) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Applied:</strong> <?= formatDateTime($member['created_at']) ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Student Card -->
                                    <?php if (!empty($member['student_card_path'])): ?>
                                        <div class="mb-3">
                                            <strong>Student Card:</strong>
                                            <img src="<?= getAppPath($member['student_card_path']) ?>" 
                                                 alt="Student Card" 
                                                 class="img-fluid rounded mt-2">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Timetable -->
                                    <?php if (!empty($member['timetable_image_path'])): ?>
                                        <div class="mb-3">
                                            <strong>Timetable:</strong>
                                            <img src="<?= getAppPath($member['timetable_image_path']) ?>" 
                                                 alt="Timetable" 
                                                 class="img-fluid rounded mt-2">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Availability Schedule -->
                                    <?php if (!empty($member['availability'])): ?>
                                        <div class="mb-3">
                                            <strong>Weekly Availability:</strong>
                                            <div class="table-responsive mt-2">
                                                <table class="table table-sm table-bordered">
                                                    <thead>
                                                        <tr>
                                                            <th>Day</th>
                                                            <th>Slot</th>
                                                            <th>Time</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($member['availability'] as $slot): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($slot['day_of_week']) ?></td>
                                                                <td>Slot <?= $slot['slot_number'] ?></td>
                                                                <td>
                                                                    <?= formatTime($slot['slot_start_time']) ?> - 
                                                                    <?= formatTime($slot['slot_end_time']) ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-success" 
                                            onclick="approveMember(<?= $member['member_id'] ?>, '<?= htmlspecialchars($member['name']) ?>')">
                                        <i class="fas fa-check me-1"></i>Approve Member
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal<?= $member['member_id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Reject Member</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Reject signup for "<strong><?= htmlspecialchars($member['name']) ?></strong>"?</p>
                                        <div class="mb-3">
                                            <label class="form-label">Reason for Rejection (Optional)</label>
                                            <textarea class="form-control" 
                                                      name="rejection_reason" 
                                                      rows="3" 
                                                      placeholder="Provide a reason..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <input type="hidden" name="member_id" value="<?= $member['member_id'] ?>">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="reject_member" class="btn btn-danger">
                                            <i class="fas fa-times me-1"></i>Reject
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Hidden form for approval -->
<form id="approveMemberForm" method="POST" style="display: none;">
    <input type="hidden" name="member_id" id="approveMemberId">
    <input type="hidden" name="approve_member" value="1">
</form>

<script>
function approveMember(memberId, memberName) {
    if (confirm(`Approve ${memberName} as a society member?`)) {
        document.getElementById('approveMemberId').value = memberId;
        document.getElementById('approveMemberForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>