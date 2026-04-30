<?php
// Check duplicate — Enterprise (reads thresholds from settings)
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');
$title = trim($_POST['title'] ?? ''); $abstract = trim($_POST['abstract'] ?? '');
if (strlen($title) < 3) { echo json_encode(['duplicates' => []]); exit(); }

$wT = intval(getSetting($conn, 'similarity_weight_title', '40'));
$wA = intval(getSetting($conn, 'similarity_weight_abstract', '30'));
$wK = intval(getSetting($conn, 'similarity_weight_keywords', '20'));
$total = $wT + $wA + $wK;

$existing = $conn->query("SELECT id, title, abstract, keywords FROM projects WHERE deleted_at IS NULL");
$dupes = []; $maxScore = 0;

while ($row = $existing->fetch_assoc()) {
    similar_text(strtolower($title), strtolower($row['title']), $tP);
    similar_text(strtolower(substr($abstract,0,400)), strtolower(substr($row['abstract'],0,400)), $aP);
    $kP = 0; if ($row['keywords']) similar_text(strtolower($abstract), strtolower($row['keywords']), $kP);
    $score = round(($tP * $wT + $aP * $wA + $kP * $wK) / $total);
    if ($score > 20) { $dupes[] = ['title' => $row['title'], 'score' => $score]; if ($score > $maxScore) $maxScore = $score; }
}
usort($dupes, fn($a,$b) => $b['score'] - $a['score']);
$level = $maxScore >= 60 ? 'danger' : ($maxScore >= 30 ? 'warning' : 'safe');
echo json_encode(['duplicates' => array_slice($dupes,0,5), 'maxScore' => $maxScore, 'level' => $level]);
exit();
?>
