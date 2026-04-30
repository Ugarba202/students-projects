<?php
// Admin Announcements — broadcast to users
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Announcements';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $targetRole = $_POST['target_role'] ?? 'all';
    $targetDept = intval($_POST['target_dept'] ?? 0);

    if (empty($title) || empty($message)) { $_SESSION['error'] = "Title and message required."; header("Location: announcements.php"); exit(); }

    $where = "WHERE deleted_at IS NULL AND status='active'";
    if ($targetRole !== 'all') $where .= " AND role='" . $conn->real_escape_string($targetRole) . "'";
    if ($targetDept) $where .= " AND department_id=$targetDept";

    $users = $conn->query("SELECT id FROM users $where");
    $count = 0;
    while ($u = $users->fetch_assoc()) { sendNotification($conn, $u['id'], $title, $message, null, 'announcement'); $count++; }
    logActivity($conn, $_SESSION['user_id'], 'announcement', "Sent announcement to $count users: $title");
    $_SESSION['success'] = "Announcement sent to $count users!";
    header("Location: announcements.php"); exit();
}

$departments = getDepartments($conn);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-md-7">
    <h2 class="fw-bold text-primary-custom mb-4"><i class="bi bi-megaphone me-2"></i>Send Announcement</h2>
    <div class="card shadow-sm"><div class="card-body p-4">
        <form method="POST">
            <div class="mb-3"><label class="form-label fw-bold">Title *</label><input type="text" class="form-control" name="title" required placeholder="e.g. System Maintenance Notice"></div>
            <div class="mb-3"><label class="form-label fw-bold">Message *</label><textarea class="form-control" name="message" rows="4" required placeholder="Write your announcement..."></textarea></div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label fw-bold">Target Role</label><select class="form-select" name="target_role"><option value="all">All Users</option>
                    <?php foreach (['student','supervisor','hod','admin','librarian'] as $r): ?><option value="<?php echo $r; ?>"><?php echo ucfirst($r).'s'; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6 mb-3"><label class="form-label fw-bold">Target Department</label><select class="form-select" name="target_dept"><option value="0">All Departments</option>
                    <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg" onclick="return confirm('Send announcement?')"><i class="bi bi-megaphone me-2"></i>Send Announcement</button></div>
        </form>
    </div></div>
    <div class="text-center mt-3"><a href="dashboard.php"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
</div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
