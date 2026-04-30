<?php
// Review Action Handler
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pid = intval($_POST['project_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '') ?: null;

if (!$pid || $rating < 1 || $rating > 5) { $_SESSION['error'] = "Invalid review."; header("Location: ../user/project_view.php?id=$pid"); exit(); }

$stmt = $conn->prepare("INSERT INTO reviews (project_id, user_id, rating, comment, is_approved) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment)");
$stmt->bind_param("iiis", $pid, $_SESSION['user_id'], $rating, $comment);
if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user_id'], 'review', "Reviewed project ID: $pid ($rating stars)", 'project', $pid);
    $_SESSION['success'] = "Review submitted!";
} else { $_SESSION['error'] = "Failed."; }
$stmt->close();
header("Location: ../user/project_view.php?id=$pid"); exit();
?>
