<?php
// Soft delete project — Enterprise
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pid = intval($_GET['id'] ?? 0);
if (!$pid) { header("Location: ../user/dashboard.php"); exit(); }

$stmt = $conn->prepare("SELECT id, title FROM projects WHERE id=? AND student_id=? AND status='pending' AND deleted_at IS NULL");
$stmt->bind_param("ii", $pid, $_SESSION['user_id']); $stmt->execute();
$p = $stmt->get_result()->fetch_assoc(); $stmt->close();

if (!$p) { $_SESSION['error'] = "Cannot delete this project."; }
else {
    $conn->query("UPDATE projects SET deleted_at = NOW() WHERE id = $pid");
    logActivity($conn, $_SESSION['user_id'], 'project_delete', "Deleted: " . $p['title'], 'project', $pid);
    $_SESSION['success'] = "Project deleted.";
}
header("Location: ../user/dashboard.php"); exit();
?>
