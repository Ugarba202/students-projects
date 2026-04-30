<?php
// =============================================
// Helper Functions — Enterprise Edition
// =============================================

/**
 * Log user activity
 */
function logActivity($conn, $userId, $action, $description, $entityType = null, $entityId = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, description, entity_type, entity_id, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssis", $userId, $action, $description, $entityType, $entityId, $ip);
    $stmt->execute();
    $stmt->close();
}

/**
 * Send notification
 */
function sendNotification($conn, $userId, $title, $message, $link = null, $type = 'general') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $type, $title, $message, $link);
    $stmt->execute();
    $stmt->close();
}

/**
 * Send notification to all admins
 */
function notifyAdmins($conn, $title, $message, $link = null) {
    $admins = $conn->query("SELECT id FROM users WHERE role='admin' AND status='active' AND deleted_at IS NULL");
    while ($a = $admins->fetch_assoc()) {
        sendNotification($conn, $a['id'], $title, $message, $link, 'admin');
    }
}

/**
 * Get unread notification count
 */
function getUnreadCount($conn, $userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    return $c;
}

/**
 * Get latest notifications
 */
function getLatestNotifications($conn, $userId, $limit = 5) {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $r = $stmt->get_result();
    $n = [];
    while ($row = $r->fetch_assoc()) $n[] = $row;
    $stmt->close();
    return $n;
}

/**
 * Get user initials
 */
function getInitials($firstName, $lastName = '') {
    $i = strtoupper(substr($firstName, 0, 1));
    if ($lastName) $i .= strtoupper(substr($lastName, 0, 1));
    return $i ?: '?';
}

/**
 * Get departments from database
 */
function getDepartments($conn) {
    $r = $conn->query("SELECT * FROM departments ORDER BY name");
    $d = [];
    while ($row = $r->fetch_assoc()) $d[] = $row;
    return $d;
}

/**
 * Get active academic session
 */
function getActiveSession($conn) {
    $r = $conn->query("SELECT * FROM academic_sessions WHERE is_active = 1 LIMIT 1");
    return $r->fetch_assoc();
}

/**
 * Get all academic sessions
 */
function getSessions($conn) {
    $r = $conn->query("SELECT * FROM academic_sessions ORDER BY start_date DESC");
    $s = [];
    while ($row = $r->fetch_assoc()) $s[] = $row;
    return $s;
}

/**
 * Read a setting value
 */
function getSetting($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ? $r['value'] : $default;
}

/**
 * Update a setting
 */
function setSetting($conn, $key, $value, $userId = null) {
    $stmt = $conn->prepare("UPDATE settings SET value = ?, updated_by = ? WHERE key_name = ?");
    $stmt->bind_param("sis", $value, $userId, $key);
    $stmt->execute();
    $stmt->close();
}

/**
 * Generate URL slug
 */
function generateSlug($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-') . '-' . substr(uniqid(), -6);
}

/**
 * Generate temporary password
 */
function generateTempPassword($length = 8) {
    return substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, $length);
}

/**
 * APA citation
 */
function generateCitation($project) {
    $author = htmlspecialchars($project['author']);
    $year = date('Y', strtotime($project['created_at']));
    $title = htmlspecialchars($project['title']);
    $dept = htmlspecialchars($project['dept_name'] ?? 'Unknown Department');
    return "$author ($year). <em>$title</em>. Department of $dept, Iya Abubakar Institute of ICT, Ahmadu Bello University, Zaria.";
}

/**
 * Time ago
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d > 30) return date('M d, Y', strtotime($datetime));
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}

/**
 * Similarity color
 */
function getSimilarityColor($score) {
    if ($score >= 60) return 'danger';
    if ($score >= 30) return 'warning';
    return 'success';
}

function getSimilarityLabel($score) {
    if ($score >= 60) return 'High Risk';
    if ($score >= 30) return 'Moderate';
    return 'Safe';
}

/**
 * Department name by ID
 */
function getDeptName($conn, $deptId) {
    $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
    $stmt->bind_param("i", $deptId);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ? $r['name'] : 'Unknown';
}

/**
 * Pagination helper
 */
function paginate($conn, $countQuery, $page, $perPage = 20) {
    $r = $conn->query($countQuery);
    $total = $r->fetch_assoc()['total'];
    $totalPages = max(1, ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return ['total' => $total, 'pages' => $totalPages, 'page' => $page, 'offset' => $offset, 'perPage' => $perPage];
}

/**
 * Render pagination HTML
 */
function renderPagination($pag, $baseUrl) {
    if ($pag['pages'] <= 1) return '';
    $html = '<nav><ul class="pagination pagination-sm justify-content-center mb-0">';
    if ($pag['page'] > 1) $html .= '<li class="page-item"><a class="page-link" href="'.$baseUrl.'page='.($pag['page']-1).'">‹</a></li>';
    for ($i = max(1, $pag['page']-2); $i <= min($pag['pages'], $pag['page']+2); $i++) {
        $active = $i == $pag['page'] ? 'active' : '';
        $html .= '<li class="page-item '.$active.'"><a class="page-link" href="'.$baseUrl.'page='.$i.'">'.$i.'</a></li>';
    }
    if ($pag['page'] < $pag['pages']) $html .= '<li class="page-item"><a class="page-link" href="'.$baseUrl.'page='.($pag['page']+1).'">›</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Get supervisors in a department
 */
function getSupervisors($conn, $deptId = null) {
    $sql = "SELECT id, first_name, last_name FROM users WHERE role IN ('supervisor','hod') AND status='active' AND deleted_at IS NULL";
    if ($deptId) $sql .= " AND department_id = $deptId";
    $sql .= " ORDER BY first_name";
    $r = $conn->query($sql);
    $s = [];
    while ($row = $r->fetch_assoc()) $s[] = $row;
    return $s;
}
?>
