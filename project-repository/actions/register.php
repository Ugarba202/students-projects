<?php
// =============================================
// Registration Action — Enterprise
// =============================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: ../register.php"); exit(); }

$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$matricNo = trim($_POST['matric_number'] ?? '') ?: null;
$deptId = intval($_POST['department_id'] ?? 0);
$level = $_POST['level'] ?? null;
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

// Validation
if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($confirm) || !$deptId) {
    $_SESSION['error'] = "All required fields must be filled.";
    header("Location: ../register.php"); exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Please enter a valid email address.";
    header("Location: ../register.php"); exit();
}
if (strlen($password) < 6) {
    $_SESSION['error'] = "Password must be at least 6 characters.";
    header("Location: ../register.php"); exit();
}
if ($password !== $confirm) {
    $_SESSION['error'] = "Passwords do not match.";
    header("Location: ../register.php"); exit();
}

// Check email uniqueness
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $_SESSION['error'] = "An account with this email already exists.";
    header("Location: ../register.php"); exit();
}
$stmt->close();

// Check matric uniqueness
if ($matricNo) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE matric_number = ?");
    $stmt->bind_param("s", $matricNo);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $_SESSION['error'] = "This matric number is already registered.";
        header("Location: ../register.php"); exit();
    }
    $stmt->close();
}

// Check registration enabled
$regEnabled = getSetting($conn, 'enable_registration', 'true');
if ($regEnabled === 'false') {
    $_SESSION['error'] = "Registration is currently disabled.";
    header("Location: ../register.php"); exit();
}

$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, matric_number, department_id, level, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'student', 'active')");
$stmt->bind_param("sssssis", $firstName, $lastName, $email, $hashed, $matricNo, $deptId, $level);

if ($stmt->execute()) {
    $newId = $stmt->insert_id;
    logActivity($conn, $newId, 'register', "$firstName $lastName registered as student", 'user', $newId);
    notifyAdmins($conn, 'New Registration', "$firstName $lastName has registered as a student.", 'users.php');
    $_SESSION['success'] = "Registration successful! Please login.";
    header("Location: ../login.php");
} else {
    $_SESSION['error'] = "Registration failed. Please try again.";
    header("Location: ../register.php");
}
$stmt->close();
$conn->close();
exit();
?>
