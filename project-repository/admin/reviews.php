<?php
// =============================================
// Admin — Reviews Moderation
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Review Moderation';

if (isset($_GET['approve'])) { $rid = intval($_GET['approve']); $conn->query("UPDATE reviews SET is_approved=1 WHERE id=$rid"); $_SESSION['success'] = "Review approved."; header("Location: reviews.php"); exit(); }
if (isset($_GET['delete'])) { $rid = intval($_GET['delete']); $conn->query("DELETE FROM reviews WHERE id=$rid"); $_SESSION['success'] = "Review deleted."; header("Location: reviews.php"); exit(); }

$reviews = $conn->query("SELECT r.*, u.first_name, u.last_name, p.title FROM reviews r JOIN users u ON r.user_id=u.id JOIN projects p ON r.project_id=p.id ORDER BY r.is_approved ASC, r.created_at DESC LIMIT 50");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-star me-2"></i>Review Moderation</h2></div>

<div class="card shadow-sm"><div class="card-body">
<div class="table-responsive"><table class="table table-hover table-sm mb-0">
    <thead class="table-light"><tr><th>User</th><th>Project</th><th>Rating</th><th>Comment</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody><?php while ($r = $reviews->fetch_assoc()): ?>
    <tr><td class="small"><?php echo htmlspecialchars($r['first_name'].' '.$r['last_name']); ?></td>
        <td class="small fw-medium"><?php echo htmlspecialchars(substr($r['title'],0,40)); ?></td>
        <td><span class="text-warning"><?php for($i=1;$i<=5;$i++) echo '<i class="bi bi-star'.($i<=$r['rating']?'-fill':'').'"></i>'; ?></span></td>
        <td class="small"><?php echo htmlspecialchars(substr($r['comment']??'—',0,60)); ?></td>
        <td><?php echo $r['is_approved']?'<span class="badge bg-success">Approved</span>':'<span class="badge bg-warning">Pending</span>'; ?></td>
        <td><?php if (!$r['is_approved']): ?><a href="reviews.php?approve=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-check"></i></a><?php endif; ?>
            <a href="reviews.php?delete=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a></td>
    </tr><?php endwhile; ?></tbody>
</table></div></div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
