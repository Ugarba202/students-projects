<?php
// Download handler — Enterprise
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pid = intval($_GET['id'] ?? 0);
if (!$pid) { header("Location: ../user/search.php"); exit(); }

$p = $conn->query("SELECT * FROM projects WHERE id=$pid AND status='approved' AND deleted_at IS NULL")->fetch_assoc();
if (!$p) { $_SESSION['error'] = "Project not available for download."; header("Location: ../user/search.php"); exit(); }

$filePath = __DIR__ . '/../uploads/' . $p['file_path'];
if (!file_exists($filePath)) { $_SESSION['error'] = "File not found."; header("Location: ../user/search.php"); exit(); }

$conn->query("UPDATE projects SET download_count = download_count + 1 WHERE id = $pid");
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$stmt = $conn->prepare("INSERT INTO downloads (project_id, user_id, ip_address) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $pid, $_SESSION['user_id'], $ip); $stmt->execute(); $stmt->close();
logActivity($conn, $_SESSION['user_id'], 'download', "Downloaded: " . $p['title'], 'project', $pid);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($p['file_path']) . '"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit();
?>
