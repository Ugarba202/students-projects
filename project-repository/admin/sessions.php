<?php
// =============================================
// Academic Session Management
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Academic Sessions';

if (isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'add') {
        $name = trim($_POST['name']); $start = $_POST['start_date']; $end = $_POST['end_date'];
        $stmt = $conn->prepare("INSERT INTO academic_sessions (name, start_date, end_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $start, $end);
        if ($stmt->execute()) { $_SESSION['success'] = "Session added."; } else $_SESSION['error'] = "Failed.";
        $stmt->close();
    } elseif ($action === 'activate') {
        $id = intval($_POST['id']);
        $conn->query("UPDATE academic_sessions SET is_active = 0");
        $conn->query("UPDATE academic_sessions SET is_active = 1 WHERE id = $id");
        $_SESSION['success'] = "Session activated.";
        logActivity($conn, $_SESSION['user_id'], 'session_activate', "Activated session ID: $id");
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $check = $conn->query("SELECT COUNT(*) as c FROM projects WHERE academic_session_id=$id")->fetch_assoc()['c'];
        if ($check > 0) { $_SESSION['error'] = "Cannot delete — $check projects use this session."; }
        else { $conn->query("DELETE FROM academic_sessions WHERE id=$id"); $_SESSION['success'] = "Session deleted."; }
    }
    header("Location: sessions.php"); exit();
}

$sessions = $conn->query("SELECT s.*, (SELECT COUNT(*) FROM projects WHERE academic_session_id=s.id AND deleted_at IS NULL) as project_count FROM academic_sessions s ORDER BY s.start_date DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="fw-bold text-primary-custom"><i class="bi bi-calendar me-2"></i>Academic Sessions</h2><p class="text-muted mb-0">Manage academic years.</p></div>
    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus me-1"></i>Add Session</button>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>#</th><th>Session</th><th>Start</th><th>End</th><th>Projects</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $i=1; while ($s = $sessions->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td class="fw-medium"><?php echo htmlspecialchars($s['name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($s['start_date'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($s['end_date'])); ?></td>
                        <td><?php echo $s['project_count']; ?></td>
                        <td><?php echo $s['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'; ?></td>
                        <td>
                            <?php if (!$s['is_active']): ?>
                            <form method="POST" class="d-inline"><input type="hidden" name="action" value="activate"><input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                <button class="btn btn-sm btn-outline-success" title="Activate"><i class="bi bi-check-circle"></i></button></form>
                            <?php endif; ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this session?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="POST"><input type="hidden" name="action" value="add">
    <div class="modal-header"><h5 class="modal-title">Add Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label fw-bold">Session Name *</label><input type="text" class="form-control" name="name" required placeholder="e.g. 2025/2026"></div>
        <div class="row"><div class="col-6 mb-3"><label class="form-label fw-bold">Start Date</label><input type="date" class="form-control" name="start_date" required></div>
        <div class="col-6 mb-3"><label class="form-label fw-bold">End Date</label><input type="date" class="form-control" name="end_date" required></div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary-custom">Add</button></div>
    </form></div></div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
