<?php
// =============================================
// Department Management
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Departments';

// Handle actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'add') {
        $name = trim($_POST['name']); $code = strtoupper(trim($_POST['code'])); $desc = trim($_POST['description'] ?? '');
        $stmt = $conn->prepare("INSERT INTO departments (name, code, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $code, $desc);
        if ($stmt->execute()) { $_SESSION['success'] = "Department added."; logActivity($conn, $_SESSION['user_id'], 'dept_add', "Added department: $name", 'department', $stmt->insert_id); }
        else $_SESSION['error'] = "Failed. Code may already exist.";
        $stmt->close();
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']); $name = trim($_POST['name']); $code = strtoupper(trim($_POST['code'])); $desc = trim($_POST['description'] ?? ''); $hodId = intval($_POST['hod_user_id']) ?: null;
        $stmt = $conn->prepare("UPDATE departments SET name=?, code=?, description=?, hod_user_id=? WHERE id=?");
        $stmt->bind_param("sssii", $name, $code, $desc, $hodId, $id);
        if ($stmt->execute()) { $_SESSION['success'] = "Department updated."; } else $_SESSION['error'] = "Update failed.";
        $stmt->close();
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $check = $conn->query("SELECT COUNT(*) as c FROM projects WHERE department_id=$id")->fetch_assoc()['c'];
        if ($check > 0) { $_SESSION['error'] = "Cannot delete — $check projects belong to this department."; }
        else { $conn->query("DELETE FROM departments WHERE id=$id"); $_SESSION['success'] = "Department deleted."; }
    }
    header("Location: departments.php"); exit();
}

$departments = $conn->query("SELECT d.*, (SELECT COUNT(*) FROM users WHERE department_id=d.id AND deleted_at IS NULL) as user_count, (SELECT COUNT(*) FROM projects WHERE department_id=d.id AND deleted_at IS NULL) as project_count, (SELECT CONCAT(first_name,' ',last_name) FROM users WHERE id=d.hod_user_id) as hod_name FROM departments d ORDER BY d.name");
$supervisors = getSupervisors($conn);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="fw-bold text-primary-custom"><i class="bi bi-building me-2"></i>Departments</h2><p class="text-muted mb-0">Manage academic departments.</p></div>
    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus me-1"></i>Add Department</button>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>#</th><th>Name</th><th>Code</th><th>HOD</th><th>Users</th><th>Projects</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $i=1; while ($d = $departments->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td class="fw-medium"><?php echo htmlspecialchars($d['name']); ?></td>
                        <td><span class="badge bg-light text-dark border"><?php echo $d['code']; ?></span></td>
                        <td><?php echo $d['hod_name'] ? htmlspecialchars($d['hod_name']) : '<span class="text-muted">—</span>'; ?></td>
                        <td><?php echo $d['user_count']; ?></td>
                        <td><?php echo $d['project_count']; ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="editDept(<?php echo htmlspecialchars(json_encode($d)); ?>)"><i class="bi bi-pencil"></i></button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this department?')">
                                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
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
    <div class="modal-header"><h5 class="modal-title">Add Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label fw-bold">Name *</label><input type="text" class="form-control" name="name" required placeholder="e.g. Computer Science"></div>
        <div class="mb-3"><label class="form-label fw-bold">Code *</label><input type="text" class="form-control" name="code" required maxlength="10" placeholder="e.g. CS"></div>
        <div class="mb-3"><label class="form-label fw-bold">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary-custom">Add</button></div>
    </form></div></div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="edit_id">
    <div class="modal-header"><h5 class="modal-title">Edit Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label fw-bold">Name *</label><input type="text" class="form-control" name="name" id="edit_name" required></div>
        <div class="mb-3"><label class="form-label fw-bold">Code *</label><input type="text" class="form-control" name="code" id="edit_code" required maxlength="10"></div>
        <div class="mb-3"><label class="form-label fw-bold">Description</label><textarea class="form-control" name="description" id="edit_desc" rows="2"></textarea></div>
        <div class="mb-3"><label class="form-label fw-bold">Head of Department</label>
            <select class="form-select" name="hod_user_id" id="edit_hod"><option value="">None</option>
            <?php foreach ($supervisors as $s): ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></option><?php endforeach; ?>
            </select></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary-custom">Save</button></div>
    </form></div></div>
</div>

<script>
function editDept(d) {
    document.getElementById('edit_id').value = d.id;
    document.getElementById('edit_name').value = d.name;
    document.getElementById('edit_code').value = d.code;
    document.getElementById('edit_desc').value = d.description || '';
    document.getElementById('edit_hod').value = d.hod_user_id || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
