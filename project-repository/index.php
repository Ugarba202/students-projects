<?php
// =============================================
// Landing Page — Enterprise with Featured Projects
// =============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Home';

$totalProjects = $conn->query("SELECT COUNT(*) as c FROM projects WHERE status='approved' AND deleted_at IS NULL")->fetch_assoc()['c'];
$totalUsers = $conn->query("SELECT COUNT(*) as c FROM users WHERE deleted_at IS NULL")->fetch_assoc()['c'];
$totalDepts = $conn->query("SELECT COUNT(*) as c FROM departments")->fetch_assoc()['c'];

$featured = $conn->query("SELECT p.*, d.name as dept_name FROM projects p LEFT JOIN departments d ON p.department_id=d.id WHERE p.featured=1 AND p.status='approved' AND p.deleted_at IS NULL ORDER BY p.download_count DESC LIMIT 6");
$recent = $conn->query("SELECT p.*, d.name as dept_name FROM projects p LEFT JOIN departments d ON p.department_id=d.id WHERE p.status='approved' AND p.deleted_at IS NULL ORDER BY p.approved_at DESC LIMIT 6");

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<div class="landing-hero text-center">
    <div class="hero-content">
        <img src="assets/images/iaiict-logo.png" alt="IAIICT Logo" class="hero-logo">
        <h1>Student Project Repository</h1>
        <p class="lead">Iya Abubakar Institute of ICT, ABU Zaria</p>
        <p class="hero-desc">A centralized digital platform for storing, searching, and managing student academic projects with intelligent duplication detection.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php if (isLoggedIn()): ?>
                <a href="user/search.php" class="btn btn-light btn-lg"><i class="bi bi-search me-2"></i>Search Projects</a>
                <a href="user/dashboard.php" class="btn btn-outline-light btn-lg"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-light btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i>Login</a>
                <a href="register.php" class="btn btn-outline-light btn-lg"><i class="bi bi-person-plus me-2"></i>Register</a>
            <?php endif; ?>
        </div>
        <div class="d-flex justify-content-center gap-5 mt-4">
            <div><h3 class="fw-bold text-white mb-0"><?php echo $totalProjects; ?></h3><small class="text-white-50">Projects</small></div>
            <div><h3 class="fw-bold text-white mb-0"><?php echo $totalUsers; ?></h3><small class="text-white-50">Users</small></div>
            <div><h3 class="fw-bold text-white mb-0"><?php echo $totalDepts; ?></h3><small class="text-white-50">Departments</small></div>
        </div>
    </div>
</div>

<!-- Featured Projects -->
<?php if ($featured->num_rows > 0): ?>
<h4 class="fw-bold text-primary-custom mt-4 mb-3"><i class="bi bi-star-fill me-2 text-warning"></i>Featured Projects</h4>
<div class="row g-3 mb-4">
    <?php while ($p = $featured->fetch_assoc()): ?>
    <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-body">
        <span class="badge bg-warning text-dark mb-2"><i class="bi bi-star-fill me-1"></i>Featured</span>
        <h6 class="fw-bold"><a href="user/project_view.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-primary-custom"><?php echo htmlspecialchars(substr($p['title'],0,60)); ?></a></h6>
        <p class="text-muted small mb-2"><?php echo htmlspecialchars($p['author']); ?> • <?php echo htmlspecialchars($p['dept_name']??''); ?></p>
        <p class="small mb-2"><?php echo htmlspecialchars(substr($p['abstract'],0,120)); ?>...</p>
        <small class="text-muted"><i class="bi bi-download me-1"></i><?php echo $p['download_count']; ?> downloads</small>
    </div></div></div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<!-- Recent Projects -->
<?php if ($recent->num_rows > 0): ?>
<h4 class="fw-bold text-primary-custom mb-3"><i class="bi bi-clock me-2"></i>Recently Approved</h4>
<div class="row g-3">
    <?php while ($p = $recent->fetch_assoc()): ?>
    <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-body">
        <h6 class="fw-bold"><a href="user/project_view.php?id=<?php echo $p['id']; ?>" class="text-decoration-none text-primary-custom"><?php echo htmlspecialchars(substr($p['title'],0,60)); ?></a></h6>
        <p class="text-muted small mb-1"><?php echo htmlspecialchars($p['author']); ?> • <?php echo htmlspecialchars($p['dept_name']??''); ?></p>
        <small class="text-muted"><i class="bi bi-download me-1"></i><?php echo $p['download_count']; ?></small>
    </div></div></div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
