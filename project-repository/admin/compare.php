<?php
// =============================================
// Manual Side-by-Side Comparison
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireApproval();
$pageTitle = 'Compare Projects';

$projectA = null; $projectB = null;
$idA = intval($_GET['a'] ?? 0);
$idB = intval($_GET['b'] ?? 0);

if ($idA) $projectA = $conn->query("SELECT p.*, d.name as dept_name FROM projects p LEFT JOIN departments d ON p.department_id=d.id WHERE p.id=$idA")->fetch_assoc();
if ($idB) $projectB = $conn->query("SELECT p.*, d.name as dept_name FROM projects p LEFT JOIN departments d ON p.department_id=d.id WHERE p.id=$idB")->fetch_assoc();

$allProjects = $conn->query("SELECT id, title, author FROM projects WHERE deleted_at IS NULL ORDER BY title LIMIT 200");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-columns-gap me-2"></i>Manual Comparison</h2><p class="text-muted">Compare two projects side-by-side.</p></div>

<div class="card shadow-sm mb-4"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5"><label class="form-label fw-bold">Project A</label>
            <select class="form-select" name="a"><option value="">Select...</option>
                <?php $allProjects->data_seek(0); while ($p = $allProjects->fetch_assoc()): ?><option value="<?php echo $p['id']; ?>" <?php echo $idA==$p['id']?'selected':''; ?>><?php echo htmlspecialchars(substr($p['title'],0,70))." — ".$p['author']; ?></option><?php endwhile; ?>
            </select></div>
        <div class="col-md-5"><label class="form-label fw-bold">Project B</label>
            <select class="form-select" name="b"><option value="">Select...</option>
                <?php $allProjects->data_seek(0); while ($p = $allProjects->fetch_assoc()): ?><option value="<?php echo $p['id']; ?>" <?php echo $idB==$p['id']?'selected':''; ?>><?php echo htmlspecialchars(substr($p['title'],0,70))." — ".$p['author']; ?></option><?php endwhile; ?>
            </select></div>
        <div class="col-md-2"><button class="btn btn-primary-custom w-100"><i class="bi bi-arrows-expand me-1"></i>Compare</button></div>
    </form>
</div></div>

<?php if ($projectA && $projectB):
    similar_text(strtolower($projectA['title']), strtolower($projectB['title']), $tSim);
    similar_text(strtolower(substr($projectA['abstract'],0,500)), strtolower(substr($projectB['abstract'],0,500)), $aSim);
    $kSim = 0; if ($projectA['keywords'] && $projectB['keywords']) similar_text(strtolower($projectA['keywords']), strtolower($projectB['keywords']), $kSim);
    $overall = round(($tSim * 40 + $aSim * 30 + $kSim * 20) / 90, 1);
?>
<div class="alert alert-<?php echo getSimilarityColor(round($overall)); ?> text-center mb-4">
    <h4 class="fw-bold mb-1">Overall Similarity: <?php echo $overall; ?>%</h4>
    <span>Title: <?php echo round($tSim); ?>% | Abstract: <?php echo round($aSim); ?>% | Keywords: <?php echo round($kSim); ?>%</span>
</div>
<div class="row g-4">
    <?php foreach ([$projectA, $projectB] as $idx => $pr): ?>
    <div class="col-md-6"><div class="card shadow-sm h-100"><div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold">Project <?php echo $idx===0?'A':'B'; ?></h6></div>
    <div class="card-body">
        <h6 class="fw-bold text-primary-custom"><?php echo htmlspecialchars($pr['title']); ?></h6>
        <p class="small text-muted"><?php echo htmlspecialchars($pr['author']); ?> | <?php echo htmlspecialchars($pr['dept_name']??''); ?></p>
        <hr><h6 class="fw-bold small">Abstract</h6>
        <p class="small" style="line-height:1.8;"><?php echo htmlspecialchars($pr['abstract']); ?></p>
        <?php if ($pr['keywords']): ?><hr><h6 class="fw-bold small">Keywords</h6>
            <div class="d-flex flex-wrap gap-1"><?php foreach (explode(',', $pr['keywords']) as $kw): ?><span class="badge bg-light text-dark border"><?php echo htmlspecialchars(trim($kw)); ?></span><?php endforeach; ?></div><?php endif; ?>
    </div></div></div>
    <?php endforeach; ?>
</div>
<?php elseif ($idA || $idB): ?>
    <div class="alert alert-warning">Please select both projects to compare.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
