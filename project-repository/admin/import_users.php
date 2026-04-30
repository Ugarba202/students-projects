<?php
// =============================================
// Admin — Bulk CSV Import
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();
$pageTitle = 'Import Users';

$importResults = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    if ($file['error'] !== UPLOAD_ERR_OK || pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $_SESSION['error'] = "Please upload a valid CSV file.";
    } else {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle); // skip header row
        $success = 0; $failed = 0; $duplicates = 0; $errors = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 4) { $failed++; continue; }
            $matricNo = trim($row[0]);
            $firstName = trim($row[1]);
            $lastName = trim($row[2]);
            $email = trim($row[3]);
            $deptCode = strtoupper(trim($row[4] ?? 'CS'));
            $level = trim($row[5] ?? '400');

            if (empty($firstName) || empty($lastName) || empty($email)) { $failed++; continue; }

            // Check duplicate
            $chk = $conn->prepare("SELECT id FROM users WHERE email = ? OR (matric_number = ? AND matric_number IS NOT NULL AND matric_number != '')");
            $chk->bind_param("ss", $email, $matricNo);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) { $duplicates++; $chk->close(); continue; }
            $chk->close();

            // Get department ID
            $dStmt = $conn->prepare("SELECT id FROM departments WHERE code = ?");
            $dStmt->bind_param("s", $deptCode);
            $dStmt->execute();
            $dR = $dStmt->get_result()->fetch_assoc();
            $deptId = $dR ? $dR['id'] : 1;
            $dStmt->close();

            $tempPass = generateTempPassword();
            $hashed = password_hash($tempPass, PASSWORD_DEFAULT);
            $matricVal = $matricNo ?: null;
            $levelVal = in_array($level, ['100','200','300','400','500','PG']) ? $level : '400';

            $ins = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, matric_number, department_id, level, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'student', 'active')");
            $ins->bind_param("sssssss", $firstName, $lastName, $email, $hashed, $matricVal, $deptId, $levelVal);
            if ($ins->execute()) { $success++; }
            else { $failed++; $errors[] = "$email: " . $conn->error; }
            $ins->close();
        }
        fclose($handle);

        $importResults = compact('success', 'failed', 'duplicates', 'errors');
        logActivity($conn, $_SESSION['user_id'], 'bulk_import', "Imported $success users ($failed failed, $duplicates duplicates)");
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="fw-bold text-primary-custom mb-4"><i class="bi bi-upload me-2"></i>Bulk Import Users</h2>

        <?php if ($importResults): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-check2-circle me-2"></i>Import Results</h5></div>
                <div class="card-body">
                    <div class="row text-center g-3">
                        <div class="col-4"><h3 class="fw-bold text-success"><?php echo $importResults['success']; ?></h3><small>Imported</small></div>
                        <div class="col-4"><h3 class="fw-bold text-warning"><?php echo $importResults['duplicates']; ?></h3><small>Duplicates</small></div>
                        <div class="col-4"><h3 class="fw-bold text-danger"><?php echo $importResults['failed']; ?></h3><small>Failed</small></div>
                    </div>
                    <?php if ($importResults['errors']): ?>
                        <hr><p class="small text-danger mb-1"><strong>Errors:</strong></p>
                        <ul class="small text-danger mb-0"><?php foreach ($importResults['errors'] as $e) echo "<li>$e</li>"; ?></ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Upload CSV File</h5>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3"><input type="file" class="form-control" name="csv_file" accept=".csv" required></div>
                    <div class="d-grid"><button type="submit" class="btn btn-primary-custom btn-lg"><i class="bi bi-upload me-2"></i>Import Users</button></div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-file-earmark-text me-2"></i>CSV Format</h5></div>
            <div class="card-body">
                <p class="mb-2">Your CSV file should have these columns (with header row):</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>matric_number</th><th>first_name</th><th>last_name</th><th>email</th><th>dept_code</th><th>level</th></tr></thead>
                        <tbody>
                            <tr><td>U19CS1001</td><td>Ahmad</td><td>Ibrahim</td><td>ahmad@student.com</td><td>CS</td><td>400</td></tr>
                            <tr><td>U19SE2002</td><td>Fatima</td><td>Yusuf</td><td>fatima@student.com</td><td>SE</td><td>300</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mt-2 mb-0">Department codes: CS, SE, IT, CYB, DS, IS, LIS. Temporary passwords auto-generated.</p>
            </div>
        </div>
        <div class="text-center mt-3"><a href="users.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Users</a></div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
