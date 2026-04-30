<?php
// =============================================
// Admin — Edit User
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Edit User';

$userId = intval($_GET['id'] ?? 0);
if (!$userId || $userId == $_SESSION['user_id']) { header("Location: users.php"); exit(); }

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) { $_SESSION['error'] = "User not found."; header("Location: users.php"); exit(); }

$departments = getDepartments($conn);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <h2 class="fw-bold text-primary-custom mb-4"><i class="bi bi-pencil-square me-2"></i>Edit User</h2>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form action="../actions/admin_users.php" method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">First Name</label><input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Last Name</label><input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">Email</label><input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled><small class="text-muted">Cannot be changed</small></div>
                    <div class="mb-3"><label class="form-label fw-bold">Matric Number</label><input type="text" class="form-control" name="matric_number" value="<?php echo htmlspecialchars($user['matric_number'] ?? ''); ?>"></div>
                    <div class="row">
                        <div class="col-4 mb-3"><label class="form-label fw-bold">Role</label>
                            <select class="form-select" name="role">
                                <?php foreach (['student','supervisor','hod','admin','librarian'] as $r): ?>
                                    <option value="<?php echo $r; ?>" <?php echo $user['role']===$r?'selected':''; ?>><?php echo ucfirst($r); ?></option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="col-4 mb-3"><label class="form-label fw-bold">Status</label>
                            <select class="form-select" name="status">
                                <?php foreach (['active','inactive','suspended','graduated'] as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $user['status']===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="col-4 mb-3"><label class="form-label fw-bold">Level</label>
                            <select class="form-select" name="level"><option value="">N/A</option>
                                <?php foreach (['100','200','300','400','500','PG'] as $l): ?>
                                    <option value="<?php echo $l; ?>" <?php echo ($user['level']??'')===$l?'selected':''; ?>><?php echo $l; ?></option>
                                <?php endforeach; ?>
                            </select></div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Department</label>
                            <select class="form-select" name="department_id"><option value="">None</option>
                                <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $user['department_id']==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Phone</label><input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"></div>
                    </div>
                    <div class="mb-4"><label class="form-label fw-bold">Reset Password</label><input type="password" class="form-control" name="new_password" placeholder="Leave empty to keep current"><small class="text-muted">Min 6 characters if changing</small></div>
                    <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-check2 me-2"></i>Save Changes</button></div>
                </form>
            </div>
        </div>
        <div class="text-center mt-3"><a href="users.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Users</a></div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
