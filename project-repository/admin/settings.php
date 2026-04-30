<?php
// =============================================
// System Settings — Enterprise
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'System Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = ['institution_name','institution_short_name','institution_email','max_upload_size_mb','allowed_file_types','similarity_warning_threshold','similarity_rejection_threshold','similarity_autoflag_threshold','similarity_weight_title','similarity_weight_abstract','similarity_weight_keywords','similarity_weight_content','maintenance_mode','enable_registration','items_per_page'];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) { setSetting($conn, $k, trim($_POST[$k]), $_SESSION['user_id']); }
    }
    // Checkboxes — if not sent, set to false
    foreach (['maintenance_mode','enable_registration'] as $cb) {
        if (!isset($_POST[$cb])) setSetting($conn, $cb, 'false', $_SESSION['user_id']);
    }
    logActivity($conn, $_SESSION['user_id'], 'settings_update', 'Updated system settings');
    $_SESSION['success'] = "Settings saved!";
    header("Location: settings.php"); exit();
}

// Load all settings
$allSettings = [];
$r = $conn->query("SELECT key_name, value FROM settings");
while ($row = $r->fetch_assoc()) $allSettings[$row['key_name']] = $row['value'];
$s = function($k, $d='') use ($allSettings) { return $allSettings[$k] ?? $d; };

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4"><h2 class="fw-bold text-primary-custom"><i class="bi bi-sliders me-2"></i>System Settings</h2><p class="text-muted">Configure system-wide parameters.</p></div>

<form method="POST">
    <!-- General -->
    <div class="card shadow-sm mb-4"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-building me-2"></i>General</h5></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label fw-bold">Institution Name</label><input type="text" class="form-control" name="institution_name" value="<?php echo htmlspecialchars($s('institution_name')); ?>"></div>
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Short Name</label><input type="text" class="form-control" name="institution_short_name" value="<?php echo htmlspecialchars($s('institution_short_name')); ?>"></div>
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Contact Email</label><input type="email" class="form-control" name="institution_email" value="<?php echo htmlspecialchars($s('institution_email')); ?>"></div>
        </div>
        <div class="row">
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Items Per Page</label><input type="number" class="form-control" name="items_per_page" value="<?php echo $s('items_per_page','20'); ?>"></div>
            <div class="col-md-3 mb-3 d-flex align-items-end">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="maintenance_mode" value="true" <?php echo $s('maintenance_mode')==='true'?'checked':''; ?>><label class="form-check-label fw-bold">Maintenance Mode</label></div>
            </div>
            <div class="col-md-3 mb-3 d-flex align-items-end">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="enable_registration" value="true" <?php echo $s('enable_registration','true')==='true'?'checked':''; ?>><label class="form-check-label fw-bold">Allow Registration</label></div>
            </div>
        </div>
    </div></div>

    <!-- Storage -->
    <div class="card shadow-sm mb-4"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-hdd me-2"></i>Storage</h5></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label fw-bold">Max Upload Size (MB)</label><input type="number" class="form-control" name="max_upload_size_mb" value="<?php echo $s('max_upload_size_mb','10'); ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label fw-bold">Allowed Types</label><input type="text" class="form-control" name="allowed_file_types" value="<?php echo htmlspecialchars($s('allowed_file_types','pdf')); ?>"></div>
        </div>
    </div></div>

    <!-- Similarity -->
    <div class="card shadow-sm mb-4"><div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-diagram-3 me-2"></i>Similarity Detection</h5></div>
    <div class="card-body">
        <h6 class="fw-bold text-muted mb-3">Thresholds (%)</h6>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label fw-bold text-warning">Warning</label><input type="number" class="form-control" name="similarity_warning_threshold" value="<?php echo $s('similarity_warning_threshold','30'); ?>" min="1" max="99"></div>
            <div class="col-md-4 mb-3"><label class="form-label fw-bold text-danger">Rejection</label><input type="number" class="form-control" name="similarity_rejection_threshold" value="<?php echo $s('similarity_rejection_threshold','60'); ?>" min="1" max="99"></div>
            <div class="col-md-4 mb-3"><label class="form-label fw-bold text-danger">Auto-Flag</label><input type="number" class="form-control" name="similarity_autoflag_threshold" value="<?php echo $s('similarity_autoflag_threshold','80'); ?>" min="1" max="99"></div>
        </div>
        <h6 class="fw-bold text-muted mb-3 mt-2">Weights (%)</h6>
        <div class="row">
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Title</label><input type="number" class="form-control" name="similarity_weight_title" value="<?php echo $s('similarity_weight_title','40'); ?>"></div>
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Abstract</label><input type="number" class="form-control" name="similarity_weight_abstract" value="<?php echo $s('similarity_weight_abstract','30'); ?>"></div>
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Keywords</label><input type="number" class="form-control" name="similarity_weight_keywords" value="<?php echo $s('similarity_weight_keywords','20'); ?>"></div>
            <div class="col-md-3 mb-3"><label class="form-label fw-bold">Content</label><input type="number" class="form-control" name="similarity_weight_content" value="<?php echo $s('similarity_weight_content','10'); ?>"></div>
        </div>
    </div></div>

    <div class="text-center"><button type="submit" class="btn btn-primary-custom btn-lg px-5"><i class="bi bi-check2 me-2"></i>Save All Settings</button></div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
