<?php
// =============================================
// Upload Action — Enterprise Schema
// =============================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: ../user/upload.php"); exit(); }

$title = trim($_POST['title'] ?? '');
$abstract = trim($_POST['abstract'] ?? '');
$keywords = trim($_POST['keywords'] ?? '');
$author = trim($_POST['author'] ?? '');
$supervisorId = intval($_POST['supervisor_id'] ?? 0) ?: null;
$deptId = intval($_POST['department_id'] ?? 0);
$sessionId = intval($_POST['session_id'] ?? 0) ?: null;
$projectType = $_POST['project_type'] ?? 'undergraduate';
$userId = $_SESSION['user_id'];

if (empty($title) || empty($abstract) || empty($author) || !$deptId) {
    $_SESSION['error'] = "All required fields must be filled.";
    header("Location: ../user/upload.php"); exit();
}

// File validation
if (!isset($_FILES['project_file']) || $_FILES['project_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = "Please select a valid PDF file.";
    header("Location: ../user/upload.php"); exit();
}

$file = $_FILES['project_file'];
$maxSize = intval(getSetting($conn, 'max_upload_size_mb', '10')) * 1024 * 1024;
if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf' || $file['size'] > $maxSize) {
    $_SESSION['error'] = "PDF only. Max " . ($maxSize / 1024 / 1024) . "MB.";
    header("Location: ../user/upload.php"); exit();
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
if (finfo_file($finfo, $file['tmp_name']) !== 'application/pdf') {
    finfo_close($finfo); $_SESSION['error'] = "Invalid file type.";
    header("Location: ../user/upload.php"); exit();
}
finfo_close($finfo);

// Similarity detection
$wTitle = intval(getSetting($conn, 'similarity_weight_title', '40'));
$wAbstract = intval(getSetting($conn, 'similarity_weight_abstract', '30'));
$wKeywords = intval(getSetting($conn, 'similarity_weight_keywords', '20'));
$wTotal = $wTitle + $wAbstract + $wKeywords;

$maxSim = 0;
$simResults = [];
$existing = $conn->query("SELECT id, title, abstract, keywords FROM projects WHERE deleted_at IS NULL AND id != 0");
while ($row = $existing->fetch_assoc()) {
    similar_text(strtolower($title), strtolower($row['title']), $tPct);
    similar_text(strtolower(substr($abstract,0,500)), strtolower(substr($row['abstract'],0,500)), $aPct);
    $kPct = 0;
    if ($keywords && $row['keywords']) { similar_text(strtolower($keywords), strtolower($row['keywords']), $kPct); }
    $overall = ($tPct * $wTitle + $aPct * $wAbstract + $kPct * $wKeywords) / $wTotal;
    if ($overall > 20) {
        $simResults[] = ['cid' => $row['id'], 'title_sim' => round($tPct,1), 'abstract_sim' => round($aPct,1), 'keyword_sim' => round($kPct,1), 'overall' => round($overall,1)];
    }
    if ($overall > $maxSim) $maxSim = $overall;
}

$simStatus = 'safe';
if ($maxSim >= 60) $simStatus = 'high_risk';
elseif ($maxSim >= 30) $simStatus = 'warning';

// Save file
$uniqueName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
if (!move_uploaded_file($file['tmp_name'], $uploadDir . $uniqueName)) {
    $_SESSION['error'] = "Upload failed."; header("Location: ../user/upload.php"); exit();
}

$slug = generateSlug($title);
$fileSize = $file['size'];

$stmt = $conn->prepare("INSERT INTO projects (title, slug, abstract, keywords, author, department_id, academic_session_id, student_id, supervisor_id, project_type, file_path, file_size, similarity_score, similarity_status, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
$stmt->bind_param("sssssiiiissidss", $title, $slug, $abstract, $keywords, $author, $deptId, $sessionId, $userId, $supervisorId, $projectType, $uniqueName, $fileSize, $maxSim, $simStatus);

if ($stmt->execute()) {
    $newProjectId = $stmt->insert_id;

    // Write similarity_checks
    usort($simResults, fn($a,$b) => $b['overall'] - $a['overall']);
    foreach (array_slice($simResults, 0, 10) as $sr) {
        $sc = $conn->prepare("INSERT INTO similarity_checks (project_id, compared_project_id, title_similarity, abstract_similarity, keyword_similarity, overall_score) VALUES (?, ?, ?, ?, ?, ?)");
        $sc->bind_param("iidddd", $newProjectId, $sr['cid'], $sr['title_sim'], $sr['abstract_sim'], $sr['keyword_sim'], $sr['overall']);
        $sc->execute(); $sc->close();
    }

    logActivity($conn, $userId, 'upload', "Uploaded: $title", 'project', $newProjectId);
    notifyAdmins($conn, 'New Project', "\"$title\" submitted by $author (Similarity: ".round($maxSim)."%)", "approve.php");

    if ($supervisorId) {
        sendNotification($conn, $supervisorId, 'New Submission', "$author submitted \"$title\" for your review.", "approve.php", 'submission');
    }

    $_SESSION['success'] = "Project uploaded! Pending approval.";
    if ($maxSim >= 30) {
        $_SESSION['warning'] = "Duplication warning: " . round($maxSim) . "% similarity detected.";
    }
    header("Location: ../user/dashboard.php");
} else {
    unlink($uploadDir . $uniqueName);
    $_SESSION['error'] = "Failed to save project: " . $conn->error;
    header("Location: ../user/upload.php");
}
$stmt->close(); $conn->close(); exit();
?>
