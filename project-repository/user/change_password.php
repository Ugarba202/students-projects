<?php
// Change Password Page
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();
$pageTitle = 'Change Password';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-md-5">
    <h2 class="fw-bold text-primary-custom mb-4"><i class="bi bi-lock me-2"></i>Change Password</h2>
    <div class="card shadow-sm"><div class="card-body p-4">
        <form action="../actions/change_password.php" method="POST">
            <div class="mb-3"><label class="form-label fw-bold">Current Password</label><input type="password" class="form-control" name="current_password" required></div>
            <div class="mb-3"><label class="form-label fw-bold">New Password</label><input type="password" class="form-control" name="new_password" required minlength="6"></div>
            <div class="mb-3"><label class="form-label fw-bold">Confirm New Password</label><input type="password" class="form-control" name="confirm_password" required minlength="6"></div>
            <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-check2 me-2"></i>Change Password</button></div>
        </form>
    </div></div>
    <div class="text-center mt-3"><a href="profile.php"><i class="bi bi-arrow-left me-1"></i>Back to Profile</a></div>
</div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
