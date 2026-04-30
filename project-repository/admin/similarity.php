<?php
// =============================================
// Admin — Similarity Reports
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Similarity Reports';

if (isset($_POST['mark_reviewed'])) {
    $sid = intval($_POST['mark_reviewed']);
    $conn->query("UPDATE similarity_checks SET status='reviewed', reviewed_by={$_SESSION['user_id']}, reviewed_at=NOW() WHERE id=$sid");
    $_SESSION['success'] = "Marked as reviewed.";
    header("Location: similarity.php"); exit();
}

$filter = $_GET['filter'] ?? '';
$where = "";
if ($filter === 'high') $where = "AND sc.overall_score >= 60";
elseif ($filter === 'medium') $where = "AND sc.overall_score BETWEEN 30 AND 59";
elseif ($filter === 'pending') $where = "AND sc.status = 'pending'";

$checks = $conn->query("SELECT sc.*, p1.title as new_title, p1.author as new_author, p2.title as compared_title FROM similarity_checks sc JOIN projects p1 ON sc.project_id=p1.id JOIN projects p2 ON sc.compared_project_id=p2.id WHERE 1=1 $where ORDER BY sc.overall_score DESC LIMIT 100");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="fw-bold text-primary-custom"><i class="bi bi-diagram-3 me-2"></i>Similarity Reports</h2>
        <p class="text-muted mb-0"><?php echo $checks->num_rows; ?> checks found</p></div>
    <a href="compare.php" class="btn btn-primary-custom btn-sm"><i class="bi bi-columns-gap me-1"></i>Manual Compare</a>
</div>

<div class="card shadow-sm mb-4"><div class="card-body">
    <div class="d-flex gap-2 flex-wrap">
        <a href="similarity.php" class="btn btn-sm <?php echo !$filter?'btn-primary-custom':'btn-outline-primary-custom'; ?>">All</a>
        <a href="similarity.php?filter=high" class="btn btn-sm <?php echo $filter==='high'?'btn-danger':'btn-outline-danger'; ?>">High Risk (60%+)</a>
        <a href="similarity.php?filter=medium" class="btn btn-sm <?php echo $filter==='medium'?'btn-warning':'btn-outline-warning'; ?>">Medium (30-59%)</a>
        <a href="similarity.php?filter=pending" class="btn btn-sm <?php echo $filter==='pending'?'btn-info':'btn-outline-info'; ?>">Pending Review</a>
    </div>
</div></div>

<div class="card shadow-sm"><div class="card-body">
<div class="table-responsive"><table class="table table-hover table-sm mb-0">
    <thead class="table-light"><tr><th>New Project</th><th>Compared With</th><th>Title%</th><th>Abstract%</th><th>KW%</th><th>Overall</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php while ($c = $checks->fetch_assoc()): ?>
    <tr>
        <td class="small fw-medium"><?php echo htmlspecialchars(substr($c['new_title'],0,40)); ?></td>
        <td class="small"><?php echo htmlspecialchars(substr($c['compared_title'],0,40)); ?></td>
        <td><?php echo round($c['title_similarity']); ?>%</td>
        <td><?php echo round($c['abstract_similarity']); ?>%</td>
        <td><?php echo round($c['keyword_similarity']); ?>%</td>
        <td><span class="badge bg-<?php echo getSimilarityColor(round($c['overall_score'])); ?>"><?php echo round($c['overall_score']); ?>%</span></td>
        <td><span class="badge bg-<?php echo $c['status']==='reviewed'?'success':($c['status']==='confirmed'?'danger':'warning'); ?>"><?php echo ucfirst($c['status']); ?></span></td>
        <td><?php if ($c['status']==='pending'): ?><form method="POST" class="d-inline"><input type="hidden" name="mark_reviewed" value="<?php echo $c['id']; ?>">
            <button class="btn btn-sm btn-outline-success"><i class="bi bi-check"></i></button></form><?php endif; ?>
            <a href="compare.php?a=<?php echo $c['project_id']; ?>&b=<?php echo $c['compared_project_id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-columns-gap"></i></a></td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table></div></div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
