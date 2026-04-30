<?php
// =============================================
// Student Dashboard — Enterprise
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();
$pageTitle = 'Dashboard';
$userId = $_SESSION['user_id'];

$stats = $conn->query("SELECT COUNT(*) as total, SUM(status='approved') as approved, SUM(status='pending') as pending, SUM(status='rejected') as rejected, COALESCE(SUM(download_count),0) as downloads FROM projects WHERE student_id=$userId AND deleted_at IS NULL")->fetch_assoc();
$projects = $conn->query("SELECT p.*, d.name as dept_name FROM projects p LEFT JOIN departments d ON p.department_id=d.id WHERE p.student_id=$userId AND p.deleted_at IS NULL ORDER BY p.created_at DESC");
$notifications = getLatestNotifications($conn, $userId, 5);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h2>
    <p class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>! <?php if ($_SESSION['dept_name'] ?? ''): ?><span class="badge" style="background:var(--primary);"><?php echo $_SESSION['dept_name']; ?></span><?php endif; ?></p></div>

<div class="row g-3 mb-4">
    <?php $cards = [['folder2','Total','primary',$stats['total']??0],['check-circle','Approved','success',$stats['approved']??0],['hourglass-split','Pending','warning',$stats['pending']??0],['download','Downloads','accent',$stats['downloads']??0]];
    foreach ($cards as $c): ?>
    <div class="col-6 col-md-3"><div class="card stat-card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-<?php echo $c[0]; ?>" style="font-size:1.8rem;color:<?php echo $c[2]==='accent'?'var(--accent)':($c[2]==='primary'?'var(--primary)':''); ?>;"></i>
        <h3 class="fw-bold mt-1 mb-0 text-<?php echo $c[2]; ?>"><?php echo $c[3]; ?></h3><small class="text-muted"><?php echo $c[1]; ?></small>
    </div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <?php $actions = [['upload.php','cloud-upload','Upload'],['search.php','search','Search'],['profile.php','person','Profile'],['bookmarks.php','bookmark','Bookmarks']];
    foreach ($actions as $a): ?>
    <div class="col-md-3"><a href="<?php echo $a[0]; ?>" class="text-decoration-none"><div class="card action-card h-100 text-center"><div class="card-body py-3">
        <i class="bi bi-<?php echo $a[1]; ?>" style="font-size:2rem;"></i><h6 class="mt-2 fw-bold text-dark"><?php echo $a[2]; ?></h6>
    </div></div></a></div>
    <?php endforeach; ?>
</div>

<?php if (!empty($notifications)): ?>
<div class="card shadow-sm mb-4"><div class="card-header bg-white d-flex justify-content-between align-items-center py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-bell me-2"></i>Notifications</h6><a href="notifications.php" class="small text-decoration-none">View all</a></div>
<div class="card-body p-0"><div class="list-group list-group-flush">
    <?php foreach ($notifications as $n): ?><div class="list-group-item py-2 px-3 <?php echo $n['is_read']?'':'bg-light'; ?>"><div class="d-flex justify-content-between"><div><strong class="small"><?php echo htmlspecialchars($n['title']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars(substr($n['message'],0,80)); ?></small></div><small class="text-muted ms-2"><?php echo timeAgo($n['created_at']); ?></small></div></div><?php endforeach; ?>
</div></div></div>
<?php endif; ?>

<div class="card shadow-sm"><div class="card-header bg-white d-flex justify-content-between align-items-center py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-folder2-open me-2"></i>My Projects</h5><span class="badge" style="background:var(--primary);"><?php echo $projects->num_rows; ?></span></div>
<div class="card-body">
<?php if ($projects->num_rows > 0): ?>
<div class="table-responsive"><table class="table table-hover mb-0"><thead class="table-light"><tr><th>#</th><th>Title</th><th>Dept</th><th>Status</th><th>Sim</th><th>DL</th><th>Actions</th></tr></thead><tbody>
<?php $i=1; while ($p = $projects->fetch_assoc()): ?>
<tr><td><?php echo $i++; ?></td>
<td class="fw-medium"><?php echo htmlspecialchars(substr($p['title'],0,50)); ?><?php if ($p['featured']): ?> <span class="badge bg-warning text-dark">★</span><?php endif; ?></td>
<td class="small"><?php echo htmlspecialchars($p['dept_name']??''); ?></td>
<td><?php $sc = ['approved'=>'success','rejected'=>'danger','pending'=>'warning','archived'=>'secondary','draft'=>'light']; echo '<span class="badge bg-'.($sc[$p['status']]??'secondary').'">'.ucfirst($p['status']).'</span>'; ?>
<?php if ($p['status']==='rejected' && $p['approval_notes']): ?><br><small class="text-danger"><?php echo htmlspecialchars(substr($p['approval_notes'],0,50)); ?></small><?php endif; ?></td>
<td><span class="badge bg-<?php echo getSimilarityColor(round($p['similarity_score'])); ?>"><?php echo round($p['similarity_score']); ?>%</span></td>
<td><?php echo $p['download_count']; ?></td>
<td><div class="btn-group btn-group-sm">
    <a href="project_view.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary"><i class="bi bi-eye"></i></a>
    <?php if ($p['status']==='pending'): ?><a href="edit_project.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-warning"><i class="bi bi-pencil"></i></a>
    <a href="../actions/delete_project.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a><?php endif; ?>
</div></td></tr>
<?php endwhile; ?></tbody></table></div>
<?php else: ?><div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><p class="mt-2 mb-0">No projects yet.</p><a href="upload.php" class="btn btn-primary-custom btn-sm mt-3">Upload Your First Project</a></div><?php endif; ?>
</div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
