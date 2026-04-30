<?php
// =============================================
// Admin — All Projects with Filters + Batch Ops
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireApproval();
$pageTitle = 'All Projects';

// Handle batch operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batch_action'])) {
    $ids = $_POST['project_ids'] ?? [];
    $batchAction = $_POST['batch_action'];
    if (!empty($ids)) {
        $idList = implode(',', array_map('intval', $ids));
        switch ($batchAction) {
            case 'approve': $conn->query("UPDATE projects SET status='approved', approved_by={$_SESSION['user_id']}, approved_at=NOW() WHERE id IN ($idList)"); break;
            case 'reject': $conn->query("UPDATE projects SET status='rejected' WHERE id IN ($idList)"); break;
            case 'archive': $conn->query("UPDATE projects SET status='archived' WHERE id IN ($idList)"); break;
        }
        logActivity($conn, $_SESSION['user_id'], 'batch_'.$batchAction, "Batch $batchAction on ".count($ids)." projects");
        $_SESSION['success'] = ucfirst($batchAction) . "d " . count($ids) . " projects.";
        header("Location: projects.php"); exit();
    }
}

$statusF = $_GET['status'] ?? '';
$deptF = intval($_GET['dept'] ?? 0);
$sessionF = intval($_GET['session'] ?? 0);
$simF = $_GET['sim'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

$where = "WHERE p.deleted_at IS NULL";
if ($statusF) $where .= " AND p.status='$statusF'";
if ($deptF) $where .= " AND p.department_id=$deptF";
if ($sessionF) $where .= " AND p.academic_session_id=$sessionF";
if ($simF === 'high') $where .= " AND p.similarity_score >= 60";
elseif ($simF === 'medium') $where .= " AND p.similarity_score BETWEEN 30 AND 59";
if ($search) { $like = $conn->real_escape_string($search); $where .= " AND (p.title LIKE '%$like%' OR p.author LIKE '%$like%')"; }

$total = $conn->query("SELECT COUNT(*) as total FROM projects p $where")->fetch_assoc()['total'];
$totalPages = max(1, ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$projects = $conn->query("SELECT p.*, d.name as dept_name, s.name as session_name, u.first_name, u.last_name FROM projects p LEFT JOIN departments d ON p.department_id=d.id LEFT JOIN academic_sessions s ON p.academic_session_id=s.id LEFT JOIN users u ON p.student_id=u.id $where ORDER BY p.created_at DESC LIMIT $offset, $perPage");

$departments = getDepartments($conn);
$sessions = getSessions($conn);
$baseUrl = "projects.php?" . http_build_query(array_filter(['status'=>$statusF,'dept'=>$deptF,'session'=>$sessionF,'sim'=>$simF,'search'=>$search])) . "&";

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="fw-bold text-primary-custom"><i class="bi bi-folder2 me-2"></i>All Projects</h2><p class="text-muted mb-0"><?php echo $total; ?> projects</p></div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Title/Author..."></div>
        <div class="col-md-2"><select class="form-select form-select-sm" name="status"><option value="">All Status</option>
            <?php foreach (['draft','pending','under_review','approved','rejected','archived'] as $s): ?><option value="<?php echo $s; ?>" <?php echo $statusF===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select class="form-select form-select-sm" name="dept"><option value="">All Depts</option>
            <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $deptF==$d['id']?'selected':''; ?>><?php echo $d['code']; ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select class="form-select form-select-sm" name="session"><option value="">All Sessions</option>
            <?php foreach ($sessions as $s): ?><option value="<?php echo $s['id']; ?>" <?php echo $sessionF==$s['id']?'selected':''; ?>><?php echo $s['name']; ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select class="form-select form-select-sm" name="sim"><option value="">All Similarity</option><option value="high" <?php echo $simF==='high'?'selected':''; ?>>High (60%+)</option><option value="medium" <?php echo $simF==='medium'?'selected':''; ?>>Medium (30-59%)</option></select></div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary-custom btn-sm flex-grow-1"><i class="bi bi-search"></i></button><a href="projects.php" class="btn btn-outline-secondary btn-sm">Clear</a></div>
    </form>
</div></div>

<!-- Batch Actions + Table -->
<form method="POST">
<div class="card shadow-sm"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex gap-2">
            <select name="batch_action" class="form-select form-select-sm" style="width:auto;">
                <option value="">Batch Action</option><option value="approve">Approve</option><option value="reject">Reject</option><option value="archive">Archive</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary-custom" onclick="return confirm('Apply batch action?')">Apply</button>
        </div>
        <small class="text-muted"><?php echo $total; ?> results</small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead class="table-light"><tr><th><input type="checkbox" id="selectAll"></th><th>Title</th><th>Author</th><th>Dept</th><th>Session</th><th>Status</th><th>Sim</th><th>DL</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($p = $projects->fetch_assoc()): ?>
                <tr>
                    <td><input type="checkbox" name="project_ids[]" value="<?php echo $p['id']; ?>" class="project-check"></td>
                    <td class="fw-medium"><a href="../user/project_view.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-primary-custom"><?php echo htmlspecialchars(substr($p['title'],0,60)); ?></a>
                        <?php if ($p['featured']): ?> <span class="badge bg-warning text-dark">★</span><?php endif; ?></td>
                    <td class="small"><?php echo htmlspecialchars($p['author']); ?></td>
                    <td class="small"><?php echo htmlspecialchars($p['dept_name'] ?? '—'); ?></td>
                    <td class="small"><?php echo $p['session_name'] ?? '—'; ?></td>
                    <td><?php $sc = ['approved'=>'success','rejected'=>'danger','pending'=>'warning','archived'=>'secondary','draft'=>'light','under_review'=>'info'];
                        echo '<span class="badge bg-'.($sc[$p['status']]??'secondary').'">'.ucfirst(str_replace('_',' ',$p['status'])).'</span>'; ?></td>
                    <td><span class="badge bg-<?php echo getSimilarityColor(round($p['similarity_score'])); ?>"><?php echo round($p['similarity_score']); ?>%</span></td>
                    <td><?php echo $p['download_count']; ?></td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <a href="../user/project_view.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <form method="POST" action="../actions/admin_projects.php" class="d-inline"><input type="hidden" name="action" value="toggle_feature"><input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                <button class="btn btn-outline-<?php echo $p['featured']?'warning':'secondary'; ?>" title="Feature"><i class="bi bi-star<?php echo $p['featured']?'-fill':''; ?>"></i></button></form>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="mt-3"><nav><ul class="pagination pagination-sm justify-content-center mb-0">
        <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $page-1; ?>">‹</a></li><?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
            <li class="page-item <?php echo $i==$page?'active':''; ?>"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $i; ?>"><?php echo $i; ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $page+1; ?>">›</a></li><?php endif; ?>
    </ul></nav></div>
    <?php endif; ?>
</div></div>
</form>

<script>document.getElementById('selectAll').addEventListener('change', function(){ document.querySelectorAll('.project-check').forEach(c => c.checked = this.checked); });</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
