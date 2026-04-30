<?php
// Bookmark Toggle
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pid = intval($_POST['project_id'] ?? 0);
if (!$pid) { header("Location: ../user/dashboard.php"); exit(); }

$chk = $conn->prepare("SELECT id FROM bookmarks WHERE user_id=? AND project_id=?");
$chk->bind_param("ii", $_SESSION['user_id'], $pid); $chk->execute();
if ($chk->get_result()->num_rows > 0) {
    $conn->query("DELETE FROM bookmarks WHERE user_id={$_SESSION['user_id']} AND project_id=$pid");
    $_SESSION['success'] = "Bookmark removed.";
} else {
    $ins = $conn->prepare("INSERT INTO bookmarks (user_id, project_id) VALUES (?, ?)");
    $ins->bind_param("ii", $_SESSION['user_id'], $pid); $ins->execute(); $ins->close();
    $_SESSION['success'] = "Project bookmarked!";
}
$chk->close();
header("Location: ../user/project_view.php?id=$pid"); exit();
?>
