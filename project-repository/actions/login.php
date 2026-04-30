<?php
// =============================================
// Login Action — Enterprise
// =============================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: ../login.php"); exit(); }

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['error'] = "All fields are required.";
    header("Location: ../login.php"); exit();
}

// Check maintenance mode
$maintenance = getSetting($conn, 'maintenance_mode', 'false');

$stmt = $conn->prepare("SELECT u.*, d.name as dept_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.email = ? AND u.deleted_at IS NULL");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Invalid email or password.";
    header("Location: ../login.php"); exit();
}

$user = $result->fetch_assoc();
$stmt->close();

if (!password_verify($password, $user['password'])) {
    $_SESSION['error'] = "Invalid email or password.";
    header("Location: ../login.php"); exit();
}

// Check status
if ($user['status'] !== 'active') {
    $statusMsg = [
        'inactive' => 'Your account is inactive. Contact admin.',
        'suspended' => 'Your account has been suspended.',
        'graduated' => 'Your account is marked as graduated.'
    ];
    $_SESSION['error'] = $statusMsg[$user['status']] ?? 'Account not active.';
    header("Location: ../login.php"); exit();
}

// Maintenance mode — only admin can login
if ($maintenance === 'true' && $user['role'] !== 'admin') {
    $_SESSION['error'] = "System is under maintenance. Please try again later.";
    header("Location: ../login.php"); exit();
}

// Create session
$_SESSION['user_id'] = $user['id'];
$_SESSION['first_name'] = $user['first_name'];
$_SESSION['last_name'] = $user['last_name'];
$_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['department_id'] = $user['department_id'];
$_SESSION['dept_name'] = $user['dept_name'];

// Update last login
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$stmt = $conn->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?");
$stmt->bind_param("si", $ip, $user['id']);
$stmt->execute();
$stmt->close();

logActivity($conn, $user['id'], 'login', 'Logged in successfully');

$welcome = "Welcome back, " . $user['first_name'] . "!";
$_SESSION['success'] = $welcome;

// Role-based redirect
switch ($user['role']) {
    case 'admin':
    case 'hod':
        header("Location: ../admin/dashboard.php"); break;
    case 'supervisor':
        header("Location: ../admin/approve.php"); break;
    default:
        header("Location: ../user/dashboard.php"); break;
}
$conn->close();
exit();
?>
