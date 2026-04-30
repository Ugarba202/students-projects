<?php
// Update project — Enterprise
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

$pid = intval($_POST['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM projects WHERE id=? AND student_id=? AND status='pending' AND deleted_at IS NULL");
$stmt->bind_param("ii", $pid, $_SESSION['user_id']); $stmt->execute();
$p = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$p) { $_SESSION['error'] = "Cannot update."; header("Location: ../user/dashboard.php"); exit(); }

$title = trim($_POST['title']); $abstract = trim($_POST['abstract']); $keywords = trim($_POST['keywords'] ?? '');
$author = trim($_POST['author']); $supervisorId = intval($_POST['supervisor_id'] ?? 0) ?: null;
$deptId = intval($_POST['department_id']); $type = $_POST['project_type'] ?? 'undergraduate';

$filePath = $p['file_path']; $fileSize = $p['file_size'];
if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['project_file'];
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'pdf') {
        $oldFile = __DIR__ . '/../uploads/' . $p['file_path'];
        if (file_exists($oldFile)) unlink($oldFile);
        $filePath = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $filePath);
        $fileSize = $file['size'];
    }
}

$slug = generateSlug($title);
$stmt = $conn->prepare("UPDATE projects SET title=?, slug=?, abstract=?, keywords=?, author=?, supervisor_id=?, department_id=?, project_type=?, file_path=?, file_size=? WHERE id=?");
$stmt->bind_param("sssssiiisii", $title, $slug, $abstract, $keywords, $author, $supervisorId, $deptId, $type, $filePath, $fileSize, $pid);
if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user_id'], 'project_edit', "Edited: $title", 'project', $pid);
    $_SESSION['success'] = "Project updated!";
} else { $_SESSION['error'] = "Failed."; }
$stmt->close();
header("Location: ../user/dashboard.php"); exit();
?>
