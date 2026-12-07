<?php
define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

requireLogin();
checkUserType(['president']);

$president_id = getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_member'])) {
    $member_id = (int)$_POST['member_id'];
    $result = removeMember($president_id, $member_id);

    $_SESSION[$result['success'] ? 'success_message' : 'error_message']
        = $result['success'] ? $result['message'] : $result['error'];

    redirectTo(getAppPath('/president/member.php'));
}

$members = getSocietyMembers($president_id, ['status' => 'approved']);

$page_title = 'Society Members';
$show_sidebar = true;

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-users me-2"></i>Society Members
            </h1>
            <p class="text-muted">Manage your society members</p>
        </div>
        <div class="col-md-6 text-md-end">
            <span class="badge bg-primary fs-6 px-3 py-2">
                Total Members: <?= count($members) ?>
            </span>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($members)): ?>
            <div class="text-center py-5">
                <h5 class="text-muted">No members yet</h5>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Registration</th>
                            <th>Designation</th>
                            <th>Phone</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($member['name']) ?></strong></td>
                                <td><?= htmlspecialchars($member['email']) ?></td>
                                <td><?= htmlspecialchars($member['registration_number']) ?></td>
                                <td><?= htmlspecialchars($member['designation_name']) ?></td>
                                <td><?= htmlspecialchars($member['phone_number']) ?></td>
                                <td><?= formatDate($member['created_at']) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-info"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewMemberModal<?= $member['member_id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger"
                                            onclick="removeMember(<?= $member['member_id'] ?>,'<?= htmlspecialchars($member['name']) ?>')">
                                        <i class="fas fa-user-times"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODALS (OUTSIDE TABLE — CRITICAL FIX) -->
<?php foreach ($members as $member): ?>
<div class="modal" id="viewMemberModal<?= $member['member_id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Member Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong>Name:</strong> <?= htmlspecialchars($member['name']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($member['email']) ?></p>
                <p><strong>Registration:</strong> <?= htmlspecialchars($member['registration_number']) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($member['phone_number']) ?></p>

                <?php if (!empty($member['student_card_path'])): ?>
                    <img src="<?= getAppPath($member['student_card_path']) ?>"
                         class="img-fluid mt-3"
                         style="max-height:300px;">
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<form id="removeMemberForm" method="POST" hidden>
    <input type="hidden" name="member_id" id="removeMemberId">
    <input type="hidden" name="remove_member" value="1">
</form>

<script>
function removeMember(id, name) {
    if (confirm(`Remove ${name}?`)) {
        document.getElementById('removeMemberId').value = id;
        document.getElementById('removeMemberForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
