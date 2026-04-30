<?php
// =============================================
// Admin User Actions Handler
// =============================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);

switch ($action) {
    case 'add':
        $fn = trim($_POST['first_name']); $ln = trim($_POST['last_name']);
        $email = trim($_POST['email']); $matric = trim($_POST['matric_number'] ?? '') ?: null;
        $role = $_POST['role']; $deptId = intval($_POST['department_id']);
        $level = $_POST['level'] ?: null; $phone = trim($_POST['phone'] ?? '') ?: null;

        $chk = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $chk->bind_param("s", $email); $chk->execute();
        if ($chk->get_result()->num_rows > 0) { $_SESSION['error'] = "Email already exists."; header("Location: ../admin/add_user.php"); exit(); }
        $chk->close();

        $tempPass = generateTempPassword();
        $hashed = password_hash($tempPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, matric_number, role, department_id, level, phone, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("sssssssss", $fn, $ln, $email, $hashed, $matric, $role, $deptId, $level, $phone);
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            logActivity($conn, $_SESSION['user_id'], 'admin_add_user', "Created user: $fn $ln ($role)", 'user', $newId);
            sendNotification($conn, $newId, 'Welcome!', "Your account has been created. Temporary password: $tempPass", 'profile.php');
            $_SESSION['success'] = "User created! Temp password: <strong>$tempPass</strong>";
        } else { $_SESSION['error'] = "Failed: " . $conn->error; }
        $stmt->close();
        header("Location: ../admin/users.php"); break;

    case 'edit':
        $fn = trim($_POST['first_name']); $ln = trim($_POST['last_name']);
        $matric = trim($_POST['matric_number'] ?? '') ?: null;
        $role = $_POST['role']; $status = $_POST['status'];
        $deptId = intval($_POST['department_id']) ?: null;
        $level = $_POST['level'] ?: null; $phone = trim($_POST['phone'] ?? '') ?: null;
        $newPass = $_POST['new_password'] ?? '';

        $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, matric_number=?, role=?, status=?, department_id=?, level=?, phone=? WHERE id=?");
        $stmt->bind_param("ssssssssi", $fn, $ln, $matric, $role, $status, $deptId, $level, $phone, $id);
        $stmt->execute(); $stmt->close();

        if (!empty($newPass) && strlen($newPass) >= 6) {
            $h = password_hash($newPass, PASSWORD_DEFAULT);
            $p = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $p->bind_param("si", $h, $id); $p->execute(); $p->close();
        }

        logActivity($conn, $_SESSION['user_id'], 'admin_edit_user', "Edited user ID: $id", 'user', $id);
        $_SESSION['success'] = "User updated.";
        header("Location: ../admin/users.php"); break;

    case 'toggle_status':
        $stmt = $conn->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=? AND id!=?");
        $stmt->bind_param("ii", $id, $_SESSION['user_id']); $stmt->execute(); $stmt->close();
        logActivity($conn, $_SESSION['user_id'], 'admin_toggle_status', "Toggled status for user ID: $id", 'user', $id);
        $_SESSION['success'] = "User status updated.";
        header("Location: ../admin/users.php"); break;

    case 'soft_delete':
        $stmt = $conn->prepare("UPDATE users SET deleted_at = NOW(), status='inactive' WHERE id=? AND id!=?");
        $stmt->bind_param("ii", $id, $_SESSION['user_id']); $stmt->execute(); $stmt->close();
        logActivity($conn, $_SESSION['user_id'], 'admin_delete_user', "Soft-deleted user ID: $id", 'user', $id);
        $_SESSION['success'] = "User soft-deleted (projects preserved).";
        header("Location: ../admin/users.php"); break;

    case 'restore':
        $stmt = $conn->prepare("UPDATE users SET deleted_at = NULL, status='active' WHERE id=?");
        $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
        logActivity($conn, $_SESSION['user_id'], 'admin_restore_user', "Restored user ID: $id", 'user', $id);
        $_SESSION['success'] = "User restored.";
        header("Location: ../admin/users.php"); break;

    default:
        header("Location: ../admin/users.php");
}
exit();
?>
