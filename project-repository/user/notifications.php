<?php
// Notifications — Enterprise
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$pageTitle = 'Notifications';
$userId = $_SESSION['user_id'];

if (isset($_GET['mark_all_read'])) { $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$userId"); $_SESSION['success'] = "All marked as read."; header("Location: notifications.php"); exit(); }
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $nid = intval($_GET['read']);
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nid AND user_id=$userId");
    $n = $conn->query("SELECT link FROM notifications WHERE id=$nid")->fetch_assoc();
    if ($n && $n['link']) { header("Location: " . $n['link']); exit(); }
    header("Location: notifications.php"); exit();
}

$notifications = $conn->query("SELECT * FROM notifications WHERE user_id=$userId ORDER BY created_at DESC LIMIT 50");
$unread = getUnreadCount($conn, $userId);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="fw-bold text-primary-custom"><i class="bi bi-bell me-2"></i>Notifications</h2><p class="text-muted mb-0"><?php echo $unread; ?> unread</p></div>
    <?php if ($unread > 0): ?><a href="notifications.php?mark_all_read=1" class="btn btn-outline-primary-custom btn-sm"><i class="bi bi-check2-all me-1"></i>Mark All Read</a><?php endif; ?>
</div>

<div class="card shadow-sm"><div class="card-body p-0">
    <?php if ($notifications->num_rows > 0): ?>
    <div class="list-group list-group-flush">
        <?php while ($n = $notifications->fetch_assoc()): ?>
        <a href="notifications.php?read=<?php echo $n['id']; ?>" class="list-group-item list-group-item-action py-3 px-4 <?php echo $n['is_read']?'':'bg-light'; ?>">
            <div class="d-flex justify-content-between align-items-start">
                <div class="d-flex gap-2">
                    <?php if (!$n['is_read']): ?><span class="badge rounded-pill bg-primary mt-1" style="width:8px;height:8px;padding:0;"></span><?php endif; ?>
                    <div>
                        <strong class="small"><?php echo htmlspecialchars($n['title']); ?></strong>
                        <p class="mb-0 small <?php echo $n['is_read']?'text-muted':''; ?>"><?php echo htmlspecialchars($n['message']); ?></p>
                        <small class="text-muted"><?php echo timeAgo($n['created_at']); ?></small>
                    </div>
                </div>
            </div>
        </a>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-5 text-muted"><i class="bi bi-bell-slash" style="font-size:2.5rem;color:var(--accent);"></i><p class="mt-3 mb-0">No notifications.</p></div>
    <?php endif; ?>
</div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
