<?php
// Change Password — Enterprise
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$current = $_POST['current_password'] ?? '';
$new = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if (empty($current) || empty($new) || empty($confirm)) { $_SESSION['error'] = "All fields required."; header("Location: ../user/change_password.php"); exit(); }
if (strlen($new) < 6) { $_SESSION['error'] = "Min 6 characters."; header("Location: ../user/change_password.php"); exit(); }
if ($new !== $confirm) { $_SESSION['error'] = "Passwords don't match."; header("Location: ../user/change_password.php"); exit(); }

$stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

if (!password_verify($current, $user['password'])) { $_SESSION['error'] = "Current password incorrect."; header("Location: ../user/change_password.php"); exit(); }

$hashed = password_hash($new, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
$stmt->bind_param("si", $hashed, $_SESSION['user_id']); $stmt->execute(); $stmt->close();
logActivity($conn, $_SESSION['user_id'], 'password_change', 'Changed password');
$_SESSION['success'] = "Password changed!";
header("Location: ../user/profile.php"); exit();
?>
