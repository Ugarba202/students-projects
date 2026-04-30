<?php
// =============================================
// Admin User Management — Paginated + Filtered
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Manage Users';

$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$deptFilter = intval($_GET['dept'] ?? 0);
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

// Build count query
$where = "WHERE u.deleted_at IS NULL";
$params = []; $types = '';
if ($search) { $like = "%$search%"; $where .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.matric_number LIKE ?)"; $params = array_merge($params, [$like,$like,$like,$like]); $types .= 'ssss'; }
if ($roleFilter) { $where .= " AND u.role = ?"; $params[] = $roleFilter; $types .= 's'; }
if ($deptFilter) { $where .= " AND u.department_id = ?"; $params[] = $deptFilter; $types .= 'i'; }
if ($statusFilter) { $where .= " AND u.status = ?"; $params[] = $statusFilter; $types .= 's'; }

$countR = $conn->query("SELECT COUNT(*) as total FROM users u $where" . (!$params ? '' : ''));
// For parameterized count we'll use a simpler approach
$totalQ = "SELECT COUNT(*) as total FROM users u $where";
if ($params) {
    $cStmt = $conn->prepare($totalQ);
    $cStmt->bind_param($types, ...$params);
    $cStmt->execute();
    $total = $cStmt->get_result()->fetch_assoc()['total'];
    $cStmt->close();
} else {
    $total = $conn->query($totalQ)->fetch_assoc()['total'];
}

$totalPages = max(1, ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT u.*, d.name as dept_name, (SELECT COUNT(*) FROM projects WHERE student_id=u.id AND deleted_at IS NULL) as project_count FROM users u LEFT JOIN departments d ON u.department_id=d.id $where ORDER BY u.created_at DESC LIMIT $offset, $perPage";
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $users = $stmt->get_result();
    $stmt->close();
} else {
    $users = $conn->query($sql);
}

$departments = getDepartments($conn);
$baseUrl = "users.php?" . http_build_query(array_filter(['search'=>$search,'role'=>$roleFilter,'dept'=>$deptFilter,'status'=>$statusFilter])) . "&";

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="fw-bold text-primary-custom"><i class="bi bi-people me-2"></i>Users</h2><p class="text-muted mb-0"><?php echo $total; ?> total users</p></div>
    <div class="d-flex gap-2">
        <a href="import_users.php" class="btn btn-outline-primary-custom btn-sm"><i class="bi bi-upload me-1"></i>Import CSV</a>
        <a href="add_user.php" class="btn btn-primary-custom btn-sm"><i class="bi bi-person-plus me-1"></i>Add User</a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, email, matric..."></div>
            <div class="col-md-2"><select class="form-select form-select-sm" name="role"><option value="">All Roles</option>
                <?php foreach (['student','supervisor','hod','admin','librarian'] as $r): ?><option value="<?php echo $r; ?>" <?php echo $roleFilter===$r?'selected':''; ?>><?php echo ucfirst($r); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><select class="form-select form-select-sm" name="dept"><option value="">All Departments</option>
                <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $deptFilter==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><select class="form-select form-select-sm" name="status"><option value="">All Status</option>
                <?php foreach (['active','inactive','suspended','graduated'] as $s): ?><option value="<?php echo $s; ?>" <?php echo $statusFilter===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary-custom btn-sm flex-grow-1"><i class="bi bi-search"></i></button><a href="users.php" class="btn btn-outline-secondary btn-sm">Clear</a></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light"><tr><th>#</th><th>Name</th><th>Email</th><th>Matric</th><th>Dept</th><th>Role</th><th>Status</th><th>Projects</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $n=$offset+1; while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $n++; ?></td>
                        <td class="fw-medium"><?php echo htmlspecialchars($u['first_name'].' '.$u['last_name']); ?></td>
                        <td class="small"><?php echo htmlspecialchars($u['email']); ?></td>
                        <td class="small"><?php echo $u['matric_number'] ?: '—'; ?></td>
                        <td class="small"><?php echo htmlspecialchars($u['dept_name'] ?? '—'); ?></td>
                        <td><?php
                            $rc = ['admin'=>'danger','supervisor'=>'warning','hod'=>'info','librarian'=>'secondary','student'=>'primary'];
                            echo '<span class="badge bg-'.($rc[$u['role']]??'primary').'">'.ucfirst($u['role']).'</span>';
                        ?></td>
                        <td><?php
                            $sc = ['active'=>'success','inactive'=>'secondary','suspended'=>'danger','graduated'=>'info'];
                            echo '<span class="badge bg-'.($sc[$u['status']]??'secondary').'">'.ucfirst($u['status']).'</span>';
                        ?></td>
                        <td><?php echo $u['project_count']; ?></td>
                        <td class="small text-muted"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                        <td>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <div class="btn-group btn-group-sm">
                                <a href="edit_user.php?id=<?php echo $u['id']; ?>" class="btn btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="../actions/admin_users.php" class="d-inline"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-outline-<?php echo $u['status']==='active'?'warning':'success'; ?>" title="<?php echo $u['status']==='active'?'Deactivate':'Activate'; ?>"><i class="bi bi-<?php echo $u['status']==='active'?'pause':'play'; ?>"></i></button></form>
                                <form method="POST" action="../actions/admin_users.php" class="d-inline" onsubmit="return confirm('Soft-delete this user?')"><input type="hidden" name="action" value="soft_delete"><input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                            </div>
                            <?php else: ?><span class="badge bg-light text-muted">You</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="mt-3">
            <nav><ul class="pagination pagination-sm justify-content-center mb-0">
                <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $page-1; ?>">‹</a></li><?php endif; ?>
                <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
                    <li class="page-item <?php echo $i==$page?'active':''; ?>"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $i; ?>"><?php echo $i; ?></a></li>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $page+1; ?>">›</a></li><?php endif; ?>
            </ul></nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
