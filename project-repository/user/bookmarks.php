<?php
// Bookmarks Page
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$pageTitle = 'Bookmarks';
$userId = $_SESSION['user_id'];

$bookmarks = $conn->query("SELECT p.*, d.name as dept_name, b.created_at as bookmarked_at FROM bookmarks b JOIN projects p ON b.project_id=p.id LEFT JOIN departments d ON p.department_id=d.id WHERE b.user_id=$userId AND p.deleted_at IS NULL ORDER BY b.created_at DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-bookmark me-2"></i>Bookmarks</h2><p class="text-muted"><?php echo $bookmarks->num_rows; ?> saved projects.</p></div>

<?php if ($bookmarks->num_rows > 0): ?>
    <div class="row g-3">
    <?php while ($p = $bookmarks->fetch_assoc()): ?>
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="fw-bold"><a href="project_view.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-primary-custom"><?php echo htmlspecialchars(substr($p['title'],0,60)); ?></a></h6>
                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($p['author']); ?> • <?php echo htmlspecialchars($p['dept_name']??''); ?></p>
                            <span class="badge bg-<?php echo ['approved'=>'success','rejected'=>'danger','pending'=>'warning'][$p['status']]??'secondary'; ?>"><?php echo ucfirst($p['status']); ?></span>
                        </div>
                        <form method="POST" action="../actions/bookmark.php"><input type="hidden" name="project_id" value="<?php echo $p['id']; ?>">
                            <button class="btn btn-sm btn-outline-warning"><i class="bi bi-bookmark-x"></i></button></form>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="card shadow-sm"><div class="card-body text-center py-5 text-muted">
        <i class="bi bi-bookmark" style="font-size:2.5rem;color:var(--accent);"></i><p class="mt-3 mb-0">No bookmarks yet.</p>
        <a href="search.php" class="btn btn-primary-custom btn-sm mt-3">Browse Projects</a></div></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
