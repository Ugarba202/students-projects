<?php
// Search Suggest — Enterprise
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) { echo json_encode(['suggestions' => []]); exit(); }

$like = '%' . $conn->real_escape_string($q) . '%';
$r = $conn->query("SELECT DISTINCT title FROM projects WHERE title LIKE '$like' AND status='approved' AND deleted_at IS NULL LIMIT 8");
$s = [];
while ($row = $r->fetch_assoc()) $s[] = $row['title'];
echo json_encode(['suggestions' => $s]);
exit();
?>
