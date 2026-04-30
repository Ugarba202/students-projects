<?php
// =============================================
// Login Page — Full-screen Hero Background
// =============================================
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: user/dashboard.php");
    }
    exit();
}

$pageTitle = 'Login';
$isAuthPage = true;
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-hero">
        <div class="auth-container">

            <!-- Logo & Institution Name -->
            <div class="auth-logo">
                <img src="assets/images/iaiict-logo.png" alt="IAIICT Logo">
                <h2>Student Project Repository</h2>
                <p>Iya Abubakar Institute of ICT, ABU Zaria</p>
            </div>

            <!-- Login Card -->
            <div class="auth-card card">
                <div class="card-body">
                    <h4 class="card-title text-center">Welcome Back</h4>
                    <p class="card-subtitle text-center">Sign in to your account</p>

                    <form action="actions/login.php" method="POST" id="loginForm">
                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                <i class="bi bi-envelope me-1"></i>Email Address
                            </label>
                            <input type="email" class="form-control" id="email" name="email"
                                   placeholder="you@example.com" required>
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock me-1"></i>Password
                            </label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Enter your password" required>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary-custom btn-lg">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Register Link -->
            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Create one here</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
