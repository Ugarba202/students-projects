<?php
// =============================================
// Approve/Reject with Comments
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireApproval();
$pageTitle = 'Approve Projects';

// Handle approve
if (isset($_GET['approve'])) {
    $pid = intval($_GET['approve']);
    $p = $conn->query("SELECT title, student_id FROM projects WHERE id=$pid")->fetch_assoc();
    if ($p) {
        $stmt = $conn->prepare("UPDATE projects SET status='approved', approved_by=?, approved_at=NOW() WHERE id=?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $pid); $stmt->execute(); $stmt->close();
        sendNotification($conn, $p['student_id'], 'Project Approved', "Your project \"{$p['title']}\" has been approved!", "../user/project_view.php?id=$pid", 'approval');
        logActivity($conn, $_SESSION['user_id'], 'approve', "Approved: ".$p['title'], 'project', $pid);
        $_SESSION['success'] = "Project approved!";
    }
    header("Location: approve.php"); exit();
}

// Handle reject with comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_id'])) {
    $pid = intval($_POST['reject_id']);
    $reason = trim($_POST['rejection_reason'] ?? 'No reason provided');
    $p = $conn->query("SELECT title, student_id FROM projects WHERE id=$pid")->fetch_assoc();
    if ($p) {
        $stmt = $conn->prepare("UPDATE projects SET status='rejected', approval_notes=?, approved_by=?, approved_at=NOW() WHERE id=?");
        $stmt->bind_param("sii", $reason, $_SESSION['user_id'], $pid); $stmt->execute(); $stmt->close();
        sendNotification($conn, $p['student_id'], 'Project Rejected', "Your project \"{$p['title']}\" was rejected. Reason: $reason", "../user/project_view.php?id=$pid", 'rejection');
        logActivity($conn, $_SESSION['user_id'], 'reject', "Rejected: ".$p['title']." — $reason", 'project', $pid);
        $_SESSION['success'] = "Project rejected.";
    }
    header("Location: approve.php"); exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $pid = intval($_GET['delete']);
    $r = $conn->query("SELECT file_path FROM projects WHERE id=$pid")->fetch_assoc();
    if ($r) {
        $fp = __DIR__ . '/../uploads/' . $r['file_path'];
        if (file_exists($fp)) unlink($fp);
        $conn->query("DELETE FROM projects WHERE id=$pid");
        logActivity($conn, $_SESSION['user_id'], 'admin_delete', "Permanently deleted project ID: $pid", 'project', $pid);
        $_SESSION['success'] = "Project deleted.";
    }
    header("Location: approve.php"); exit();
}

$pending = $conn->query("SELECT p.*, d.name as dept_name, u.first_name, u.last_name, sv.first_name as sv_fn, sv.last_name as sv_ln FROM projects p LEFT JOIN departments d ON p.department_id=d.id LEFT JOIN users u ON p.student_id=u.id LEFT JOIN users sv ON p.supervisor_id=sv.id WHERE p.status='pending' AND p.deleted_at IS NULL ORDER BY p.created_at DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h2 class="fw-bold text-primary-custom"><i class="bi bi-check2-square me-2"></i>Pending Approvals</h2>
    <p class="text-muted"><?php echo $pending->num_rows; ?> projects awaiting review.</p>
</div>

<?php if ($pending->num_rows > 0): ?>
    <?php while ($p = $pending->fetch_assoc()): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <h5 class="fw-bold text-primary-custom mb-1"><?php echo htmlspecialchars($p['title']); ?></h5>
                    <p class="text-muted small mb-2">
                        <i class="bi bi-person me-1"></i><?php echo htmlspecialchars($p['author']); ?>
                        <span class="mx-1">|</span><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($p['dept_name']); ?>
                        <span class="mx-1">|</span><i class="bi bi-person-badge me-1"></i>By: <?php echo htmlspecialchars(($p['first_name']??'').' '.($p['last_name']??'')); ?>
                        <?php if ($p['sv_fn']): ?><span class="mx-1">|</span><i class="bi bi-mortarboard me-1"></i>Supervisor: <?php echo htmlspecialchars($p['sv_fn'].' '.$p['sv_ln']); ?><?php endif; ?>
                    </p>
                    <?php $sc = round($p['similarity_score']); ?>
                    <span class="badge bg-<?php echo getSimilarityColor($sc); ?>"><i class="bi bi-diagram-3 me-1"></i><?php echo $sc; ?>% — <?php echo getSimilarityLabel($sc); ?></span>
                    <?php if ($p['keywords']): ?>
                        <?php foreach (array_slice(explode(',', $p['keywords']),0,5) as $kw): ?><span class="badge bg-light text-dark border ms-1"><?php echo htmlspecialchars(trim($kw)); ?></span><?php endforeach; ?>
                    <?php endif; ?>
                    <p class="mt-2 mb-0 text-secondary small"><?php echo htmlspecialchars(substr($p['abstract'], 0, 300)); ?>...</p>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3 flex-wrap">
                <a href="approve.php?approve=<?php echo $p['id']; ?>" class="btn btn-success btn-sm"><i class="bi bi-check-circle me-1"></i>Approve</a>
                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $p['id']; ?>"><i class="bi bi-x-circle me-1"></i>Reject</button>
                <a href="../uploads/<?php echo htmlspecialchars($p['file_path']); ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-pdf me-1"></i>View PDF</a>
                <a href="../user/project_view.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-eye me-1"></i>Full Details</a>
                <a href="approve.php?delete=<?php echo $p['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete?')"><i class="bi bi-trash me-1"></i>Delete</a>
            </div>
        </div>
    </div>
    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal<?php echo $p['id']; ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form method="POST"><input type="hidden" name="reject_id" value="<?php echo $p['id']; ?>">
        <div class="modal-header"><h5 class="modal-title">Reject: <?php echo htmlspecialchars(substr($p['title'],0,50)); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label fw-bold">Rejection Reason *</label>
            <select class="form-select mb-2" onchange="document.getElementById('reason<?php echo $p['id']; ?>').value = this.value">
                <option value="">Custom reason...</option>
                <option value="High similarity detected with existing projects">High similarity detected</option>
                <option value="Incomplete abstract — please provide more detail">Incomplete abstract</option>
                <option value="Wrong file format or corrupted PDF">Wrong format</option>
                <option value="Title does not meet academic standards">Title issue</option>
                <option value="Missing keywords or supervisor information">Missing metadata</option>
            </select>
            <textarea class="form-control" name="rejection_reason" id="reason<?php echo $p['id']; ?>" rows="3" required placeholder="Provide feedback to the student..."></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning">Reject</button></div>
        </form></div></div>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="card shadow-sm"><div class="card-body text-center py-5 text-muted">
        <i class="bi bi-check-circle" style="font-size:2.5rem;color:var(--accent);"></i>
        <p class="mt-3 mb-0">No pending projects. All caught up! 🎉</p>
    </div></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
