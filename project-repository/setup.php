<?php
// =============================================
// Admin Account Setup
// =============================================
// Visit this page ONCE after importing database.sql
// Then DELETE this file for security!
// =============================================

require_once __DIR__ . '/config/db.php';

$message = '';

// Check if admin already exists
$check = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
if ($check->num_rows > 0) {
    $message = '<div class="alert alert-warning">Admin account already exists. Delete this file (setup.php) for security.</div>';
} else {
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role, status) VALUES (?, ?, ?, ?, 'admin', 'active')");
    $fn = 'System'; $ln = 'Administrator'; $em = 'admin@iaiict.edu.ng';
    $stmt->bind_param("ssss", $fn, $ln, $em, $password);
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">
            <h5>✅ Admin account created!</h5>
            <p><strong>Email:</strong> admin@iaiict.edu.ng<br><strong>Password:</strong> admin123</p>
            <p class="mb-0 text-danger fw-bold">⚠️ DELETE this setup.php file immediately!</p>
        </div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to create admin: ' . $conn->error . '</div>';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html><head><title>Setup - IAIICT</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow" style="max-width:500px;width:100%;"><div class="card-body p-4">
<h4 class="text-center mb-3">🔧 System Setup</h4><?php echo $message; ?>
<a href="login.php" class="btn btn-primary w-100">Go to Login</a>
</div></div></body></html>
