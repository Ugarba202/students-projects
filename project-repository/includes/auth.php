<?php
// =============================================
// Authentication & Authorization
// 5 Roles: student, supervisor, hod, admin, librarian
// =============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

function isStudent() {
    return isLoggedIn() && $_SESSION['user_role'] === 'student';
}

function isSupervisor() {
    return isLoggedIn() && $_SESSION['user_role'] === 'supervisor';
}

function isHOD() {
    return isLoggedIn() && $_SESSION['user_role'] === 'hod';
}

function isLibrarian() {
    return isLoggedIn() && $_SESSION['user_role'] === 'librarian';
}

/** Can approve/reject projects: admin, supervisor, hod */
function canApproveProjects() {
    return isAdmin() || isSupervisor() || isHOD();
}

/** Can manage users: admin only */
function canManageUsers() {
    return isAdmin();
}

/** Can view analytics: admin, hod */
function canViewAnalytics() {
    return isAdmin() || isHOD();
}

function getUserRole() {
    return $_SESSION['user_role'] ?? '';
}

function getUserFullName() {
    return ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '');
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Please login to access this page.";
        header("Location: /project-repository/login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        header("Location: /project-repository/login.php");
        exit();
    }
}

function requireStudent() {
    requireLogin();
    if (!isStudent()) {
        $_SESSION['error'] = "Access denied.";
        header("Location: /project-repository/login.php");
        exit();
    }
}

function requireSupervisor() {
    requireLogin();
    if (!isSupervisor() && !isAdmin() && !isHOD()) {
        $_SESSION['error'] = "Access denied. Supervisor privileges required.";
        header("Location: /project-repository/login.php");
        exit();
    }
}

function requireApproval() {
    requireLogin();
    if (!canApproveProjects()) {
        $_SESSION['error'] = "Access denied.";
        header("Location: /project-repository/login.php");
        exit();
    }
}
?>
