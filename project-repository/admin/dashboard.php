<?php
// =============================================
// Admin Dashboard — Enterprise
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireApproval();
$pageTitle = 'Admin Dashboard';

$totalUsers = $conn->query("SELECT COUNT(*) as c FROM users WHERE deleted_at IS NULL")->fetch_assoc()['c'];
$totalProjects = $conn->query("SELECT COUNT(*) as c FROM projects WHERE deleted_at IS NULL")->fetch_assoc()['c'];
$pendingProjects = $conn->query("SELECT COUNT(*) as c FROM projects WHERE status='pending' AND deleted_at IS NULL")->fetch_assoc()['c'];
$totalDownloads = $conn->query("SELECT COALESCE(SUM(download_count),0) as c FROM projects")->fetch_assoc()['c'];
$featuredCount = $conn->query("SELECT COUNT(*) as c FROM projects WHERE featured=1 AND deleted_at IS NULL")->fetch_assoc()['c'];
$highRisk = $conn->query("SELECT COUNT(*) as c FROM projects WHERE similarity_status='high_risk' AND deleted_at IS NULL")->fetch_assoc()['c'];

// Storage
$storageBytes = 0;
$uploadDir = __DIR__ . '/../uploads/';
if (is_dir($uploadDir)) foreach (glob($uploadDir . '*') as $f) if (is_file($f)) $storageBytes += filesize($f);
$storageMB = round($storageBytes / (1024 * 1024), 1);

// Monthly data (line chart)
$monthlyQ = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as m, COUNT(*) as c FROM projects WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY m ORDER BY m");
$months = []; $monthCounts = [];
while ($r = $monthlyQ->fetch_assoc()) { $months[] = date('M Y', strtotime($r['m'].'-01')); $monthCounts[] = $r['c']; }

// Dept data (pie)
$deptQ = $conn->query("SELECT d.name, COUNT(p.id) as c FROM departments d LEFT JOIN projects p ON p.department_id=d.id AND p.deleted_at IS NULL GROUP BY d.id ORDER BY c DESC");
$deptLabels = []; $deptCounts = [];
while ($r = $deptQ->fetch_assoc()) { $deptLabels[] = $r['name']; $deptCounts[] = $r['c']; }

// Recent activity
$recentActivity = $conn->query("SELECT a.*, u.first_name, u.last_name FROM activity_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 10");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>
    <p class="text-muted">System overview • <?php echo date('l, F j, Y'); ?></p></div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <?php $cards = [
        ['people','Users','primary',$totalUsers],['folder2','Projects','info',$totalProjects],
        ['hourglass','Pending','warning',$pendingProjects],['download','Downloads','success',$totalDownloads],
        ['star','Featured','warning',$featuredCount],['exclamation-triangle','High Risk','danger',$highRisk]
    ]; foreach ($cards as $c): ?>
    <div class="col-6 col-md-2"><div class="card stat-card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-<?php echo $c[0]; ?>" style="font-size:1.5rem;"></i>
        <h3 class="fw-bold mt-1 mb-0 text-<?php echo $c[2]; ?>"><?php echo $c[3]; ?></h3>
        <small class="text-muted"><?php echo $c[1]; ?></small>
    </div></div></div>
    <?php endforeach; ?>
</div>

<!-- Quick Actions -->
<div class="row g-3 mb-4">
    <?php $qa = [['approve.php','check-circle','Approve','Review pending submissions'],['projects.php','folder2','Projects','Browse all projects'],['reports.php','graph-up','Reports','View analytics'],['settings.php','sliders','Settings','System configuration']];
    foreach ($qa as $a): ?>
    <div class="col-md-3"><a href="<?php echo $a[0]; ?>" class="text-decoration-none"><div class="card action-card h-100 text-center"><div class="card-body py-3">
        <i class="bi bi-<?php echo $a[1]; ?>" style="font-size:2rem;"></i>
        <h6 class="mt-2 fw-bold text-dark"><?php echo $a[2]; ?></h6><small class="text-muted"><?php echo $a[3]; ?></small>
    </div></div></a></div>
    <?php endforeach; ?>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-md-7"><div class="card shadow-sm h-100"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-graph-up me-2"></i>Upload Trend (12 Months)</h6></div>
        <div class="card-body"><canvas id="lineChart"></canvas></div></div></div>
    <div class="col-md-5"><div class="card shadow-sm h-100"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-pie-chart me-2"></i>Projects by Department</h6></div>
        <div class="card-body"><canvas id="deptChart"></canvas></div></div></div>
</div>

<!-- Activity Feed -->
<div class="card shadow-sm"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-activity me-2"></i>Recent Activity</h6></div>
<div class="card-body p-0"><div class="list-group list-group-flush">
    <?php while ($a = $recentActivity->fetch_assoc()): ?>
    <div class="list-group-item py-2 px-4"><div class="d-flex justify-content-between"><div>
        <strong class="small"><?php echo htmlspecialchars(($a['first_name']??'System').' '.($a['last_name']??'')); ?></strong>
        <span class="small text-muted"> — <?php echo htmlspecialchars($a['description']); ?></span></div>
        <small class="text-muted"><?php echo timeAgo($a['created_at']); ?></small></div></div>
    <?php endwhile; ?>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: { labels: <?php echo json_encode($months); ?>, datasets: [{ label: 'Uploads', data: <?php echo json_encode($monthCounts); ?>, borderColor: '#0d7377', backgroundColor: 'rgba(13,115,119,0.1)', fill: true, tension: 0.3, borderWidth: 2 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
new Chart(document.getElementById('deptChart'), {
    type: 'doughnut',
    data: { labels: <?php echo json_encode($deptLabels); ?>, datasets: [{ data: <?php echo json_encode($deptCounts); ?>, backgroundColor: ['#0d7377','#14b8a6','#5eead4','#f59e0b','#6366f1','#ef4444','#8b5cf6'], borderWidth: 2 }] },
    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
