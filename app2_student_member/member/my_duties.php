<?php
define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config_app.php';

requireLogin();
checkUserType(['member']);

$member_id = getUserId();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_duty_status'])) {
        $duty_id = (int)$_POST['duty_id'];
        $status = $_POST['status'];
        $result = updateDutyStatus($member_id, $duty_id, $status);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
        redirectTo(getAppPath('/member/my_duties.php'));
    }
    
    if (isset($_POST['update_organizer_status'])) {
        $organizer_id = (int)$_POST['organizer_id'];
        $status = $_POST['status'];
        $result = updateOrganizerStatus($member_id, $organizer_id, $status);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
        redirectTo(getAppPath('/member/my_duties.php'));
    }
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filter_array = [];

if ($filter === 'pending') {
    $filter_array['status'] = 'pending';
} elseif ($filter === 'accepted') {
    $filter_array['status'] = 'accepted';
} elseif ($filter === 'upcoming') {
    $filter_array['upcoming'] = true;
}

$duties = getMemberDuties($member_id, $filter_array);

// Get organizer assignments
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT eo.*, e.title, e.event_date, e.event_time, e.venue, p.society_name
    FROM event_organizers eo
    JOIN events e ON eo.event_id = e.event_id
    JOIN presidents p ON e.president_id = p.president_id
    WHERE eo.member_id = ?
    ORDER BY e.event_date DESC
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$organizers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'My Duties';
$show_sidebar = true;
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header mb-4">
    <h1 class="page-title"><i class="fas fa-clipboard-list me-2"></i>My Duties</h1>
    <p class="text-muted">Manage your event duties and organizer roles</p>
</div>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link duties-tab <?= !isset($_GET['tab']) || $_GET['tab'] === 'duties' ? 'active' : '' ?>" href="?tab=duties">
            <i class="fas fa-tasks me-2"></i>Duties
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link organizer-tab <?= isset($_GET['tab']) && $_GET['tab'] === 'organizer' ? 'active' : '' ?>" href="?tab=organizer">
            <i class="fas fa-user-tie me-2"></i>Organizer Roles
        </a>
    </li>
</ul>

<?php if (!isset($_GET['tab']) || $_GET['tab'] === 'duties'): ?>
    <!-- Duties Tab -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="tab" value="duties">
                <div class="col-md-10">
                    <select name="filter" class="form-select">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Duties</option>
                        <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="accepted" <?= $filter === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                        <option value="upcoming" <?= $filter === 'upcoming' ? 'selected' : '' ?>>Upcoming Events</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (empty($duties)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-clipboard fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No duties assigned</h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Duty</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($duties as $duty): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($duty['title']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($duty['society_name']) ?></small>
                                    </td>
                                    <td><?= nl2br(htmlspecialchars($duty['duty_description'])) ?></td>
                                    <td>
                                        <small>
                                            <?= formatDate($duty['event_date']) ?><br>
                                            <?= formatTime(date('H:i:s', strtotime($duty['duty_start_time']))) ?> - 
                                            <?= formatTime(date('H:i:s', strtotime($duty['duty_end_time']))) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'pending' => 'warning',
                                            'accepted' => 'success',
                                            'withdrawn' => 'danger',
                                            'needs_review' => 'info'
                                        ];
                                        $color = $statusColors[$duty['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $color ?>">
                                            <?= ucfirst($duty['status']) ?>
                                        </span>
                                        <?php if ($duty['has_conflict']): ?>
                                            <br><span class="badge bg-warning mt-1">Has Conflict</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($duty['status'] === 'pending'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="duty_id" value="<?= $duty['duty_id'] ?>">
                                                <input type="hidden" name="status" value="accepted">
                                                <!-- <button type="submit" name="update_duty_status" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Accept
                                                </button> -->
                                                <button type="submit" name="update_duty_status" class="btn btn-primary w-100"><i class="fas fa-check"></i>Accept</button>
                                                
                                            </form>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="duty_id" value="<?= $duty['duty_id'] ?>">
                                                <input type="hidden" name="status" value="withdrawn">
                                                <!-- <button type="submit" name="update_duty_status" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-times"></i> Decline
                                                </button> -->
                                             <button type="submit" name="update_duty_status" class="btn btn-primary w-100"><i class="fas fa-times"></i>Decline</button>

                                            </form>
                                        <?php elseif ($duty['status'] === 'accepted'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="duty_id" value="<?= $duty['duty_id'] ?>">
                                                <input type="hidden" name="status" value="withdrawn">
                                                <button type="submit" name="update_duty_status" class="btn btn-primary w-100" onclick="return confirm('Withdraw from this duty?')">
                                                    <i class="fas fa-user-times"></i> Withdraw
                                                </button>
                                             <!-- <button type="submit" name="update_duty_status" class="btn btn-primary w-100"><i class="fas fa-times"></i>Decline</button> -->

                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>
    <!-- Organizer Tab -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($organizers)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-user-tie fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No organizer roles assigned</h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Role</th>
                                <th>Date & Time</th>
                                <th>Venue</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($organizers as $org): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($org['title']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($org['society_name']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($org['role']) ?></td>
                                    <td>
                                        <small>
                                            <?= formatDate($org['event_date']) ?><br>
                                            <?= formatTime($org['event_time']) ?>
                                        </small>
                                    </td>
                                    <td><?= htmlspecialchars($org['venue']) ?></td>
                                    <td>
                                        <?php
                                        $statusColors = ['pending' => 'warning', 'accepted' => 'success', 'withdrawn' => 'danger'];
                                        $color = $statusColors[$org['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $color ?>"><?= ucfirst($org['status']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($org['status'] === 'pending'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="organizer_id" value="<?= $org['organizer_id'] ?>">
                                                <input type="hidden" name="status" value="accepted">
                                                <!-- <button type="submit" name="update_organizer_status" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Accept
                                                </button> -->
                                            <button type="submit" name="update_organizer_status" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>Accept</button>

                                                
                                            </form>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="organizer_id" value="<?= $org['organizer_id'] ?>">
                                                <input type="hidden" name="status" value="withdrawn">
                                                <!-- <button type="submit" name="update_organizer_status" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-times"></i> Decline
                                                </button> -->
                                            <button type="submit" name="update_organizer_status" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>Decline</button>


                                            </form>
                                        <?php elseif ($org['status'] === 'accepted'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="organizer_id" value="<?= $org['organizer_id'] ?>">
                                                <input type="hidden" name="status" value="withdrawn">
                                                <button type="submit" name="update_organizer_status" class="btn btn-primary w-100" onclick="return confirm('Withdraw from organizer role?')">
                                                    <i class="fas fa-user-times"></i> Withdraw
                                                </button>

                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<style>
    /* Duties tab - green */
.nav-tabs .nav-link.duties-tab {
    color: #ffffff;
    background-color: #28a745; /* green */
    border-color: #28a745;
}

.nav-tabs .nav-link.duties-tab.active {
    background-color: #218838; /* darker green when active */
    border-color: #218838;
}

/* Organizer Roles tab - orange */
.nav-tabs .nav-link.organizer-tab {
    color: #ffffff;
    background-color: #fd7e14; /* orange */
    border-color: #fd7e14;
}

.nav-tabs .nav-link.organizer-tab.active {
    background-color: #e8590c; /* darker orange when active */
    border-color: #e8590c;
}

/* Optional hover effect */
.nav-tabs .nav-link.duties-tab:hover {
    background-color: #218838;
}

.nav-tabs .nav-link.organizer-tab:hover {
    background-color: #e8590c;
}
</style>


<?php include dirname(__DIR__) . '/includes/footer.php'; ?>