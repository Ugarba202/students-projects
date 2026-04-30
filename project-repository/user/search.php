<?php
// =============================================
// Smart Search — Enterprise
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$pageTitle = 'Search';

$q = trim($_GET['q'] ?? '');
$deptF = intval($_GET['dept'] ?? 0);
$sessionF = intval($_GET['session'] ?? 0);
$typeF = $_GET['type'] ?? '';
$results = null;

if ($q || $deptF || $sessionF || $typeF) {
    $where = "WHERE p.status='approved' AND p.deleted_at IS NULL";
    if ($q) { $qe = $conn->real_escape_string($q); $where .= " AND MATCH(p.title, p.abstract, p.keywords) AGAINST('$qe')"; }
    if ($deptF) $where .= " AND p.department_id=$deptF";
    if ($sessionF) $where .= " AND p.academic_session_id=$sessionF";
    if ($typeF) { $te = $conn->real_escape_string($typeF); $where .= " AND p.project_type='$te'"; }

    $select = "SELECT p.*, d.name as dept_name, s.name as session_name";
    if ($q) $select .= ", MATCH(p.title, p.abstract, p.keywords) AGAINST('$qe') as relevance";
    $select .= " FROM projects p LEFT JOIN departments d ON p.department_id=d.id LEFT JOIN academic_sessions s ON p.academic_session_id=s.id $where";
    if ($q) $select .= " ORDER BY relevance DESC";
    else $select .= " ORDER BY p.created_at DESC";
    $select .= " LIMIT 50";
    $results = $conn->query($select);

    if ($q) logActivity($conn, $_SESSION['user_id'], 'search', "Searched: $q", null, null);
}

$departments = getDepartments($conn);
$sessions = getSessions($conn);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-search me-2"></i>Search Projects</h2></div>

<div class="card shadow-sm mb-4"><div class="card-body">
    <form method="GET" id="searchForm">
        <div class="position-relative mb-3">
            <input type="text" class="form-control form-control-lg" id="searchInput" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search by title, keywords, abstract...">
            <div id="suggestionsDropdown" class="suggestions-dropdown d-none"></div>
        </div>
        <div class="row g-2">
            <div class="col-md-3"><select class="form-select form-select-sm" name="dept"><option value="">All Departments</option>
                <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $deptF==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><select class="form-select form-select-sm" name="session"><option value="">All Sessions</option>
                <?php foreach ($sessions as $s): ?><option value="<?php echo $s['id']; ?>" <?php echo $sessionF==$s['id']?'selected':''; ?>><?php echo $s['name']; ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><select class="form-select form-select-sm" name="type"><option value="">All Types</option>
                <?php foreach (['undergraduate','masters','phd','diploma'] as $t): ?><option value="<?php echo $t; ?>" <?php echo $typeF===$t?'selected':''; ?>><?php echo ucfirst($t); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><button class="btn btn-primary-custom btn-sm w-100"><i class="bi bi-search me-1"></i>Search</button></div>
        </div>
    </form>
</div></div>

<?php if ($results !== null): ?>
    <p class="text-muted mb-3"><?php echo $results->num_rows; ?> result(s) found</p>
    <?php if ($results->num_rows > 0): while ($p = $results->fetch_assoc()): ?>
        <div class="card project-result-card border mb-3"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <h6 class="fw-bold mb-1"><a href="project_view.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-primary-custom"><?php echo htmlspecialchars($p['title']); ?></a>
                        <?php if ($p['featured']): ?> <span class="badge bg-warning text-dark">★</span><?php endif; ?></h6>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($p['author']); ?> • <?php echo htmlspecialchars($p['dept_name']??''); ?> • <?php echo $p['session_name']??''; ?> • <?php echo ucfirst($p['project_type']); ?></p>
                    <p class="mb-2 small"><?php echo htmlspecialchars(substr($p['abstract'],0,200)); ?>...</p>
                    <?php if ($p['keywords']): foreach (array_slice(explode(',', $p['keywords']),0,5) as $kw): ?><span class="badge bg-light text-dark border me-1"><?php echo htmlspecialchars(trim($kw)); ?></span><?php endforeach; endif; ?>
                </div>
                <div class="text-end ms-3">
                    <a href="project_view.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary-custom btn-sm mb-1 d-block"><i class="bi bi-eye me-1"></i>View</a>
                    <a href="../actions/download.php?id=<?php echo $p['id']; ?>" class="btn btn-primary-custom btn-sm d-block"><i class="bi bi-download me-1"></i><?php echo $p['download_count']; ?></a>
                </div>
            </div>
        </div></div>
    <?php endwhile; else: ?>
        <div class="card shadow-sm"><div class="card-body text-center py-5 text-muted"><i class="bi bi-search" style="font-size:2.5rem;color:var(--accent);"></i><p class="mt-3 mb-0">No results found.</p></div></div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
