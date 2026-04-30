<?php
// Activity Log — Enterprise
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$pageTitle = 'Activity Log';
$userId = $_SESSION['user_id'];

$activities = $conn->query("SELECT * FROM activity_log WHERE user_id=$userId ORDER BY created_at DESC LIMIT 50");
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-clock-history me-2"></i>Activity Log</h2></div>

<div class="card shadow-sm"><div class="card-body p-0">
    <?php if ($activities->num_rows > 0): ?>
    <div class="list-group list-group-flush">
    <?php while ($a = $activities->fetch_assoc()):
        $icon = match($a['action']) { 'upload'=>'bi-cloud-upload', 'download'=>'bi-download', 'profile_update'=>'bi-person-gear', 'password_change'=>'bi-lock', 'project_edit'=>'bi-pencil', 'project_delete'=>'bi-trash', 'login'=>'bi-box-arrow-in-right', 'search'=>'bi-search', 'review'=>'bi-star', default=>'bi-activity' };
    ?>
    <div class="list-group-item py-3 px-4"><div class="d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:var(--bg);color:var(--primary);"><i class="bi <?php echo $icon; ?>"></i></div>
        <div class="flex-grow-1"><p class="mb-0 fw-medium"><?php echo htmlspecialchars($a['description']); ?></p>
            <small class="text-muted"><?php echo timeAgo($a['created_at']); ?> · <?php echo date('M d, Y h:i A', strtotime($a['created_at'])); ?></small></div>
    </div></div>
    <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-5 text-muted"><i class="bi bi-clock-history" style="font-size:2.5rem;color:var(--accent);"></i><p class="mt-3 mb-0">No activity yet.</p></div>
    <?php endif; ?>
</div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
