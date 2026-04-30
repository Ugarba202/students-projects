<?php
// =============================================
// Profile Management — Enterprise
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$pageTitle = 'Profile';
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT u.*, d.name as dept_name FROM users u LEFT JOIN departments d ON u.department_id=d.id WHERE u.id=?");
$stmt->bind_param("i", $userId); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();
$departments = getDepartments($conn);
$stats = $conn->query("SELECT COUNT(*) as total, SUM(status='approved') as approved, COALESCE(SUM(download_count),0) as downloads FROM projects WHERE student_id=$userId AND deleted_at IS NULL")->fetch_assoc();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <div class="profile-avatar mx-auto mb-3"><?php echo getInitials($user['first_name'], $user['last_name']); ?></div>
                <h4 class="fw-bold"><?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?></h4>
                <p class="text-muted mb-1"><?php echo ucfirst($user['role']); ?> <?php if ($user['dept_name']): ?>• <?php echo htmlspecialchars($user['dept_name']); ?><?php endif; ?></p>
                <div class="d-flex justify-content-center gap-4 mt-3">
                    <div><h5 class="fw-bold text-primary-custom mb-0"><?php echo $stats['total']??0; ?></h5><small class="text-muted">Projects</small></div>
                    <div><h5 class="fw-bold text-success mb-0"><?php echo $stats['approved']??0; ?></h5><small class="text-muted">Approved</small></div>
                    <div><h5 class="fw-bold mb-0" style="color:var(--accent);"><?php echo $stats['downloads']??0; ?></h5><small class="text-muted">Downloads</small></div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-person-gear me-2"></i>Edit Profile</h5></div>
            <div class="card-body p-4">
                <form action="../actions/update_profile.php" method="POST">
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">First Name</label><input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">Last Name</label><input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">Email</label><input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Phone</label><input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']??''); ?>"></div>
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Matric Number</label><input type="text" class="form-control" name="matric_number" value="<?php echo htmlspecialchars($user['matric_number']??''); ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Department</label>
                            <select class="form-select" name="department_id"><option value="">Select</option>
                                <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $user['department_id']==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Level</label>
                            <select class="form-select" name="level"><option value="">N/A</option>
                                <?php foreach (['100','200','300','400','500','PG'] as $l): ?><option value="<?php echo $l; ?>" <?php echo ($user['level']??'')===$l?'selected':''; ?>><?php echo $l; ?></option><?php endforeach; ?>
                            </select></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">Bio</label><textarea class="form-control" name="bio" rows="3"><?php echo htmlspecialchars($user['bio']??''); ?></textarea></div>
                    <div class="d-grid"><button type="submit" class="btn btn-primary-custom"><i class="bi bi-check2 me-2"></i>Update Profile</button></div>
                </form>
            </div>
        </div>

        <div class="text-center"><a href="change_password.php" class="btn btn-outline-primary-custom btn-sm"><i class="bi bi-lock me-1"></i>Change Password</a>
            <a href="activity.php" class="btn btn-outline-secondary btn-sm ms-2"><i class="bi bi-clock-history me-1"></i>Activity Log</a></div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
