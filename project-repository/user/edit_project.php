<?php
// Edit Project — Enterprise
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();
$pageTitle = 'Edit Project';

$pid = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM projects WHERE id=? AND student_id=? AND status='pending' AND deleted_at IS NULL");
$stmt->bind_param("ii", $pid, $_SESSION['user_id']); $stmt->execute();
$p = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$p) { $_SESSION['error'] = "Cannot edit."; header("Location: dashboard.php"); exit(); }

$departments = getDepartments($conn);
$supervisors = getSupervisors($conn, $_SESSION['department_id'] ?? null);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-md-8">
    <h2 class="fw-bold text-primary-custom mb-4"><i class="bi bi-pencil-square me-2"></i>Edit Project</h2>
    <div id="duplicateWarning" class="d-none"></div>
    <div class="card shadow-sm"><div class="card-body p-4">
        <form action="../actions/update_project.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <div class="mb-3"><label class="form-label fw-bold">Title *</label><input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($p['title']); ?>" required></div>
            <div class="mb-3"><label class="form-label fw-bold">Abstract *</label><textarea class="form-control" id="abstract" name="abstract" rows="5" required><?php echo htmlspecialchars($p['abstract']); ?></textarea></div>
            <div class="mb-3"><label class="form-label fw-bold">Keywords</label><input type="text" class="form-control" name="keywords" value="<?php echo htmlspecialchars($p['keywords']??''); ?>"></div>
            <div class="row">
                <div class="col-6 mb-3"><label class="form-label fw-bold">Author</label><input type="text" class="form-control" name="author" value="<?php echo htmlspecialchars($p['author']); ?>" required></div>
                <div class="col-6 mb-3"><label class="form-label fw-bold">Supervisor</label><select class="form-select" name="supervisor_id"><option value="">None</option>
                    <?php foreach ($supervisors as $s): ?><option value="<?php echo $s['id']; ?>" <?php echo $p['supervisor_id']==$s['id']?'selected':''; ?>><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label fw-bold">Department</label><select class="form-select" name="department_id" required><option value="">Select</option>
                    <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $p['department_id']==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6 mb-3"><label class="form-label fw-bold">Type</label><select class="form-select" name="project_type">
                    <?php foreach (['undergraduate','masters','phd','diploma'] as $t): ?><option value="<?php echo $t; ?>" <?php echo $p['project_type']===$t?'selected':''; ?>><?php echo ucfirst($t); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="mb-4"><label class="form-label fw-bold">Replace PDF (optional)</label><input type="file" class="form-control" name="project_file" accept=".pdf"><small class="text-muted">Leave empty to keep current file.</small></div>
            <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-check2 me-2"></i>Update</button></div>
        </form>
    </div></div>
    <div class="text-center mt-3"><a href="dashboard.php"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
</div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
