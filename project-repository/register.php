<?php
// =============================================
// Registration Page — Enterprise
// =============================================
$isAuthPage = true;
$pageTitle = 'Register';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
$departments = getDepartments($conn);
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
    <div class="auth-hero">
        <div class="auth-container">
            <div class="auth-logo">
                <img src="assets/images/iaiict-logo.png" alt="IAIICT Logo">
                <h2>Create Your Account</h2>
                <p>Student Project Repository — IAIICT, ABU Zaria</p>
            </div>
            <div class="auth-card">
                <div class="card-body">
                    <h4 class="card-title text-center">Register</h4>
                    <p class="card-subtitle text-center">Fill in your details to get started</p>
                    <form action="actions/register.php" method="POST">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="first_name" required placeholder="e.g. Ahmad">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="last_name" required placeholder="e.g. Ibrahim">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required placeholder="your@email.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Matric Number</label>
                            <input type="text" class="form-control" name="matric_number" placeholder="e.g. U19CS1001">
                        </div>
                        <div class="row">
                            <div class="col-8 mb-3">
                                <label class="form-label fw-bold">Department <span class="text-danger">*</span></label>
                                <select class="form-select" name="department_id" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4 mb-3">
                                <label class="form-label fw-bold">Level</label>
                                <select class="form-select" name="level">
                                    <option value="">Level</option>
                                    <option value="100">100</option>
                                    <option value="200">200</option>
                                    <option value="300">300</option>
                                    <option value="400">400</option>
                                    <option value="500">500</option>
                                    <option value="PG">PG</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" name="password" required minlength="6">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">Confirm <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" name="confirm_password" required minlength="6">
                            </div>
                        </div>
                        <div class="d-grid mt-2">
                            <button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-person-plus me-2"></i>Register</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
