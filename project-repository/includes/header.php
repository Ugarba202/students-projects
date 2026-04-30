<?php
// =============================================
// Header — Enterprise with 5-Role Navigation
// =============================================
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$unreadCount = 0;
$latestNotifs = [];
if (isLoggedIn()) {
    require_once __DIR__ . '/../config/db.php';
    $unreadCount = getUnreadCount($conn, $_SESSION['user_id']);
    $latestNotifs = getLatestNotifications($conn, $_SESSION['user_id'], 5);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Student Project Repository System - IAIICT, ABU Zaria">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Project Repository | IAIICT</title>
    <link rel="icon" type="image/png" href="/project-repository/assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/project-repository/assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php if (!isset($isAuthPage) || !$isAuthPage): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary-custom">
    <div class="container">
        <a class="navbar-brand" href="/project-repository/index.php">
            <img src="/project-repository/assets/images/iaiict-logo.png" alt="IAIICT">
            <span>Project Repository</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (isLoggedIn()): ?>

                    <?php if (isAdmin() || isHOD()): ?>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/admin/dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-gear me-1"></i>Manage</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/project-repository/admin/projects.php"><i class="bi bi-folder2 me-2"></i>Projects</a></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/approve.php"><i class="bi bi-check-circle me-2"></i>Approvals</a></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/users.php"><i class="bi bi-people me-2"></i>Users</a></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/departments.php"><i class="bi bi-building me-2"></i>Departments</a></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/sessions.php"><i class="bi bi-calendar me-2"></i>Sessions</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/similarity.php"><i class="bi bi-diagram-3 me-2"></i>Similarity</a></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/reviews.php"><i class="bi bi-star me-2"></i>Reviews</a></li>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-graph-up me-1"></i>Reports</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/project-repository/admin/reports.php"><i class="bi bi-bar-chart me-2"></i>Analytics</a></li>
                                <li><a class="dropdown-item" href="/project-repository/admin/settings.php"><i class="bi bi-sliders me-2"></i>Settings</a></li>
                            </ul>
                        </li>
                    <?php elseif (isSupervisor()): ?>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/admin/approve.php"><i class="bi bi-check-circle me-1"></i>Approvals</a></li>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/admin/projects.php"><i class="bi bi-folder2 me-1"></i>Projects</a></li>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/user/search.php"><i class="bi bi-search me-1"></i>Search</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/user/dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/user/upload.php"><i class="bi bi-cloud-upload me-1"></i>Upload</a></li>
                        <li class="nav-item"><a class="nav-link" href="/project-repository/user/search.php"><i class="bi bi-search me-1"></i>Search</a></li>
                    <?php endif; ?>

                    <!-- Notification Bell -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem;"><?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width:320px;max-height:350px;overflow-y:auto;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <?php if (!empty($latestNotifs)): ?>
                                <?php foreach ($latestNotifs as $n): ?>
                                    <li><a class="dropdown-item small py-2 <?php echo $n['is_read'] ? '' : 'fw-medium'; ?>" href="/project-repository/user/notifications.php?read=<?php echo $n['id']; ?>">
                                        <strong><?php echo htmlspecialchars(substr($n['title'], 0, 50)); ?></strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars(substr($n['message'], 0, 60)); ?></span><br>
                                        <span class="text-muted" style="font-size:0.7rem;"><?php echo timeAgo($n['created_at']); ?></span>
                                    </a></li>
                                <?php endforeach; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center small" href="/project-repository/user/notifications.php">View all</a></li>
                            <?php else: ?>
                                <li><span class="dropdown-item small text-muted">No notifications</span></li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <!-- User Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-muted"><?php echo ucfirst($_SESSION['user_role']); ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/project-repository/user/profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="/project-repository/user/bookmarks.php"><i class="bi bi-bookmark me-2"></i>Bookmarks</a></li>
                            <li><a class="dropdown-item" href="/project-repository/user/activity.php"><i class="bi bi-clock-history me-2"></i>Activity</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="/project-repository/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="/project-repository/login.php"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="/project-repository/register.php"><i class="bi bi-person-plus me-1"></i>Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<!-- Flash Messages -->
<div class="<?php echo (isset($isAuthPage) && $isAuthPage) ? 'position-fixed top-0 start-50 translate-middle-x mt-3' : 'container mt-3'; ?>" style="z-index:9999;<?php echo (isset($isAuthPage) && $isAuthPage) ? 'max-width:450px;width:90%;' : ''; ?>">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['warning'])): ?>
        <div class="alert alert-warning alert-dismissible fade show"><i class="bi bi-exclamation-circle-fill me-2"></i><?php echo $_SESSION['warning']; unset($_SESSION['warning']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
</div>

<?php if (!isset($isAuthPage) || !$isAuthPage): ?>
<main class="container py-4">
<?php endif; ?>
