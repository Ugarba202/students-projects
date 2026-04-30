<?php
// =============================================
// Admin Project Actions Handler
// =============================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireApproval();

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);

switch ($action) {
    case 'toggle_feature':
        $conn->query("UPDATE projects SET featured = NOT featured WHERE id = $id");
        logActivity($conn, $_SESSION['user_id'], 'toggle_feature', "Toggled featured for project ID: $id", 'project', $id);
        $_SESSION['success'] = "Featured status updated.";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../admin/projects.php')); break;

    case 'archive':
        $conn->query("UPDATE projects SET status='archived' WHERE id = $id");
        logActivity($conn, $_SESSION['user_id'], 'archive', "Archived project ID: $id", 'project', $id);
        $_SESSION['success'] = "Project archived.";
        header("Location: ../admin/projects.php"); break;

    case 'permanent_delete':
        $r = $conn->query("SELECT file_path, student_id, title FROM projects WHERE id=$id")->fetch_assoc();
        if ($r) {
            $fp = __DIR__ . '/../uploads/' . $r['file_path'];
            if (file_exists($fp)) unlink($fp);
            $conn->query("DELETE FROM projects WHERE id=$id");
            logActivity($conn, $_SESSION['user_id'], 'permanent_delete', "Deleted project: " . $r['title'], 'project', $id);
            $_SESSION['success'] = "Project permanently deleted.";
        }
        header("Location: ../admin/projects.php"); break;

    default:
        header("Location: ../admin/projects.php");
}
exit();
?>
