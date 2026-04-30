<?php
// =============================================
// Admin — Add User Manually
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Add User';
$departments = getDepartments($conn);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <h2 class="fw-bold text-primary-custom mb-4"><i class="bi bi-person-plus me-2"></i>Add User</h2>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form action="../actions/admin_users.php" method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">First Name *</label><input type="text" class="form-control" name="first_name" required></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Last Name *</label><input type="text" class="form-control" name="last_name" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">Email *</label><input type="email" class="form-control" name="email" required></div>
                    <div class="mb-3"><label class="form-label fw-bold">Matric Number</label><input type="text" class="form-control" name="matric_number" placeholder="For students"></div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Role *</label>
                            <select class="form-select" name="role" required>
                                <option value="student">Student</option>
                                <option value="supervisor">Supervisor</option>
                                <option value="hod">HOD</option>
                                <option value="admin">Admin</option>
                                <option value="librarian">Librarian</option>
                            </select></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Department *</label>
                            <select class="form-select" name="department_id" required><option value="">Select</option>
                                <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?>
                            </select></div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Level</label>
                            <select class="form-select" name="level"><option value="">N/A</option>
                                <?php foreach (['100','200','300','400','500','PG'] as $l): ?><option value="<?php echo $l; ?>"><?php echo $l; ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Phone</label><input type="text" class="form-control" name="phone"></div>
                    </div>
                    <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>A temporary password will be auto-generated and shown after creation.</div>
                    <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-person-plus me-2"></i>Create User</button></div>
                </form>
            </div>
        </div>
        <div class="text-center mt-3"><a href="users.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Users</a></div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
