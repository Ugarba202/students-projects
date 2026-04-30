<?php
// =============================================
// Enhanced Upload — DB Departments + Sessions + Supervisors
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();
$pageTitle = 'Upload Project';
$departments = getDepartments($conn);
$activeSession = getActiveSession($conn);
$supervisors = getSupervisors($conn, $_SESSION['department_id'] ?? null);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="mb-4">
            <h2 class="fw-bold text-primary-custom"><i class="bi bi-cloud-upload me-2"></i>Upload Project</h2>
            <p class="text-muted">Fill in the details below. The system will check for similar existing projects.</p>
        </div>
        <div id="duplicateWarning" class="d-none"></div>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form action="../actions/upload_project.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3"><label class="form-label fw-bold"><i class="bi bi-type me-1"></i>Project Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" required placeholder="Enter your project title">
                        <small class="text-muted">Real-time similarity check.</small></div>
                    <div class="mb-3"><label class="form-label fw-bold"><i class="bi bi-text-paragraph me-1"></i>Abstract <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="abstract" name="abstract" rows="5" required placeholder="Write a brief summary"></textarea></div>
                    <div class="mb-3"><label class="form-label fw-bold"><i class="bi bi-tags me-1"></i>Keywords</label>
                        <input type="text" class="form-control" name="keywords" placeholder="e.g. machine learning, AI, data mining">
                        <small class="text-muted">Comma-separated</small></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold"><i class="bi bi-person me-1"></i>Author <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="author" value="<?php echo htmlspecialchars($_SESSION['first_name'].' '.$_SESSION['last_name']); ?>" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold"><i class="bi bi-person-badge me-1"></i>Supervisor</label>
                            <select class="form-select" name="supervisor_id"><option value="">Select Supervisor</option>
                                <?php foreach ($supervisors as $s): ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></option><?php endforeach; ?>
                            </select></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label fw-bold"><i class="bi bi-building me-1"></i>Department <span class="text-danger">*</span></label>
                            <select class="form-select" name="department_id" required><option value="">Select</option>
                                <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo ($_SESSION['department_id']??0)==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4 mb-3"><label class="form-label fw-bold"><i class="bi bi-calendar me-1"></i>Session</label>
                            <input type="text" class="form-control" value="<?php echo $activeSession ? htmlspecialchars($activeSession['name']) : 'N/A'; ?>" disabled>
                            <input type="hidden" name="session_id" value="<?php echo $activeSession['id'] ?? 0; ?>"></div>
                        <div class="col-md-4 mb-3"><label class="form-label fw-bold"><i class="bi bi-mortarboard me-1"></i>Type</label>
                            <select class="form-select" name="project_type">
                                <option value="undergraduate">Undergraduate</option><option value="masters">Masters</option><option value="phd">PhD</option><option value="diploma">Diploma</option>
                            </select></div>
                    </div>
                    <div class="mb-4"><label class="form-label fw-bold"><i class="bi bi-file-earmark-pdf me-1"></i>Project File (PDF) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="project_file" accept=".pdf" required>
                        <small class="text-muted">PDF only. Max <?php echo getSetting($conn, 'max_upload_size_mb', '10'); ?>MB.</small></div>
                    <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-cloud-upload me-2"></i>Submit Project</button></div>
                </form>
            </div>
        </div>
        <div class="text-center mt-3"><a href="dashboard.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Dashboard</a></div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
