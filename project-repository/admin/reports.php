<?php
// Admin Reports — Enterprise
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Reports';

$totalProjects = $conn->query("SELECT COUNT(*) as c FROM projects WHERE deleted_at IS NULL")->fetch_assoc()['c'];
$totalUsers = $conn->query("SELECT COUNT(*) as c FROM users WHERE deleted_at IS NULL")->fetch_assoc()['c'];
$totalDownloads = $conn->query("SELECT COALESCE(SUM(download_count),0) as c FROM projects")->fetch_assoc()['c'];
$totalReviews = $conn->query("SELECT COUNT(*) as c FROM reviews")->fetch_assoc()['c'];

$storageBytes = 0; $uploadDir = __DIR__ . '/../uploads/';
if (is_dir($uploadDir)) foreach (glob($uploadDir.'*') as $f) if (is_file($f)) $storageBytes += filesize($f);
$storageMB = round($storageBytes / (1024*1024), 1);

// Top downloads
$topDL = $conn->query("SELECT p.title, p.author, d.name as dept_name, p.download_count FROM projects p LEFT JOIN departments d ON p.department_id=d.id WHERE p.status='approved' AND p.deleted_at IS NULL ORDER BY p.download_count DESC LIMIT 10");
// Monthly
$monthlyQ = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') as m, COUNT(*) as c FROM projects WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY m ORDER BY m");
$months=[]; $mc=[];
while($r=$monthlyQ->fetch_assoc()){ $months[]=date('M Y',strtotime($r['m'].'-01')); $mc[]=$r['c']; }
// Dept
$deptQ = $conn->query("SELECT d.name, COUNT(p.id) as c, COALESCE(SUM(p.download_count),0) as dl FROM departments d LEFT JOIN projects p ON p.department_id=d.id AND p.deleted_at IS NULL GROUP BY d.id ORDER BY c DESC");
$dl=[]; $dc=[]; $dDl=[];
while($r=$deptQ->fetch_assoc()){ $dl[]=$r['name']; $dc[]=$r['c']; $dDl[]=$r['dl']; }
// Similarity distribution
$simDist = $conn->query("SELECT CASE WHEN similarity_score>=60 THEN 'High Risk' WHEN similarity_score>=30 THEN 'Warning' ELSE 'Safe' END as level, COUNT(*) as c FROM projects WHERE deleted_at IS NULL GROUP BY level");
$simLabels=[]; $simCounts=[];
while($r=$simDist->fetch_assoc()){ $simLabels[]=$r['level']; $simCounts[]=$r['c']; }
// Keywords
$kwCounts=[];
$kwData = $conn->query("SELECT keywords FROM projects WHERE keywords IS NOT NULL AND keywords!='' AND deleted_at IS NULL");
while($r=$kwData->fetch_assoc()){ foreach(explode(',',$r['keywords']) as $kw){ $kw=strtolower(trim($kw)); if($kw) $kwCounts[$kw]=($kwCounts[$kw]??0)+1; } }
arsort($kwCounts); $topKW = array_slice($kwCounts,0,15,true);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-graph-up me-2"></i>Reports & Analytics</h2></div>

<div class="row g-3 mb-4">
    <?php $cards=[['folder2','Projects','primary',$totalProjects],['people','Users','info',$totalUsers],['download','Downloads','success',$totalDownloads],['star','Reviews','warning',$totalReviews],['hdd','Storage','danger',"$storageMB MB"]];
    foreach($cards as $c): ?>
    <div class="col-6 col-md"><div class="card stat-card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-<?php echo $c[0]; ?>" style="font-size:1.5rem;"></i>
        <h3 class="fw-bold mt-1 mb-0 text-<?php echo $c[2]; ?>"><?php echo $c[3]; ?></h3>
        <small class="text-muted"><?php echo $c[1]; ?></small>
    </div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-7"><div class="card shadow-sm h-100"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-bar-chart me-2"></i>Monthly Uploads</h6></div>
        <div class="card-body"><canvas id="monthlyChart"></canvas></div></div></div>
    <div class="col-md-5"><div class="card shadow-sm h-100"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-pie-chart me-2"></i>By Department</h6></div>
        <div class="card-body"><canvas id="deptChart"></canvas></div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-diagram-3 me-2"></i>Similarity Distribution</h6></div>
        <div class="card-body"><canvas id="simChart"></canvas></div></div></div>
    <div class="col-md-8"><div class="card shadow-sm"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-trophy me-2"></i>Top Downloaded</h6></div>
        <div class="card-body"><div class="table-responsive"><table class="table table-hover table-sm mb-0"><thead class="table-light"><tr><th>#</th><th>Title</th><th>Dept</th><th>Downloads</th></tr></thead>
            <tbody><?php $i=1; while($r=$topDL->fetch_assoc()): ?><tr><td><?php echo $i++; ?></td><td class="fw-medium"><?php echo htmlspecialchars(substr($r['title'],0,50)); ?></td>
                <td class="small"><?php echo htmlspecialchars($r['dept_name']??''); ?></td><td><span class="badge" style="background:var(--primary);"><?php echo $r['download_count']; ?></span></td></tr><?php endwhile; ?>
            </tbody></table></div></div></div></div>
</div>

<?php if(!empty($topKW)): ?>
<div class="card shadow-sm mb-4"><div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-tags me-2"></i>Popular Keywords</h6></div>
<div class="card-body"><div class="d-flex flex-wrap gap-2">
    <?php foreach($topKW as $kw=>$c): ?><span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.85rem;"><?php echo htmlspecialchars($kw); ?> <small class="text-muted">(<?php echo $c; ?>)</small></span><?php endforeach; ?>
</div></div></div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('monthlyChart'),{type:'bar',data:{labels:<?php echo json_encode($months); ?>,datasets:[{label:'Uploads',data:<?php echo json_encode($mc); ?>,backgroundColor:'rgba(13,115,119,0.7)',borderColor:'#0d7377',borderWidth:1,borderRadius:6}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}});
new Chart(document.getElementById('deptChart'),{type:'doughnut',data:{labels:<?php echo json_encode($dl); ?>,datasets:[{data:<?php echo json_encode($dc); ?>,backgroundColor:['#0d7377','#14b8a6','#5eead4','#f59e0b','#6366f1','#ef4444','#8b5cf6'],borderWidth:2}]},options:{responsive:true,plugins:{legend:{position:'bottom',labels:{boxWidth:12}}}}});
new Chart(document.getElementById('simChart'),{type:'pie',data:{labels:<?php echo json_encode($simLabels); ?>,datasets:[{data:<?php echo json_encode($simCounts); ?>,backgroundColor:['#22c55e','#f59e0b','#ef4444'],borderWidth:2}]},options:{responsive:true,plugins:{legend:{position:'bottom'}}}});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
