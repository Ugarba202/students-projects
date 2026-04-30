<?php
// =============================================
// Update Profile Action — Enterprise
// =============================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$userId = $_SESSION['user_id'];
$fn = trim($_POST['first_name'] ?? '');
$ln = trim($_POST['last_name'] ?? '');
$phone = trim($_POST['phone'] ?? '') ?: null;
$matric = trim($_POST['matric_number'] ?? '') ?: null;
$deptId = intval($_POST['department_id'] ?? 0) ?: null;
$level = $_POST['level'] ?? null;
$bio = trim($_POST['bio'] ?? '') ?: null;

if (empty($fn) || empty($ln)) { $_SESSION['error'] = "Name is required."; header("Location: ../user/profile.php"); exit(); }

$stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, phone=?, matric_number=?, department_id=?, level=?, bio=? WHERE id=?");
$stmt->bind_param("ssssissi", $fn, $ln, $phone, $matric, $deptId, $level, $bio, $userId);
if ($stmt->execute()) {
    $_SESSION['first_name'] = $fn;
    $_SESSION['last_name'] = $ln;
    $_SESSION['user_name'] = "$fn $ln";
    $_SESSION['department_id'] = $deptId;
    logActivity($conn, $userId, 'profile_update', 'Updated profile');
    $_SESSION['success'] = "Profile updated.";
} else { $_SESSION['error'] = "Update failed."; }
$stmt->close();
header("Location: ../user/profile.php"); exit();
?>
