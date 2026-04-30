<?php
// =============================================
// Project View — Enterprise with Reviews + Bookmarks
// =============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pid = intval($_GET['id'] ?? 0);
if (!$pid) { header("Location: dashboard.php"); exit(); }

// Increment view count
$conn->query("UPDATE projects SET view_count = view_count + 1 WHERE id = $pid");

$p = $conn->query("SELECT p.*, d.name as dept_name, s.name as session_name, u.first_name as s_fn, u.last_name as s_ln, sv.first_name as sv_fn, sv.last_name as sv_ln, ab.first_name as ab_fn, ab.last_name as ab_ln FROM projects p LEFT JOIN departments d ON p.department_id=d.id LEFT JOIN academic_sessions s ON p.academic_session_id=s.id LEFT JOIN users u ON p.student_id=u.id LEFT JOIN users sv ON p.supervisor_id=sv.id LEFT JOIN users ab ON p.approved_by=ab.id WHERE p.id=$pid AND p.deleted_at IS NULL")->fetch_assoc();
if (!$p) { $_SESSION['error'] = "Not found."; header("Location: dashboard.php"); exit(); }
$pageTitle = $p['title'];

// Check bookmark
$isBookmarked = false;
$bStmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id=? AND project_id=?");
$bStmt->bind_param("ii", $_SESSION['user_id'], $pid); $bStmt->execute();
$isBookmarked = $bStmt->get_result()->num_rows > 0; $bStmt->close();

// Reviews
$reviews = $conn->query("SELECT r.*, u.first_name, u.last_name FROM reviews r JOIN users u ON r.user_id=u.id WHERE r.project_id=$pid AND r.is_approved=1 ORDER BY r.created_at DESC");
$avgR = $conn->query("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE project_id=$pid AND is_approved=1")->fetch_assoc();

// Similarity checks
$simChecks = $conn->query("SELECT sc.*, p2.title as compared_title FROM similarity_checks sc JOIN projects p2 ON sc.compared_project_id=p2.id WHERE sc.project_id=$pid ORDER BY sc.overall_score DESC LIMIT 5");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <!-- Header -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h2 class="fw-bold text-primary-custom"><?php echo htmlspecialchars($p['title']); ?></h2>
                    <?php if ($p['featured']): ?><span class="badge bg-warning text-dark me-2"><i class="bi bi-star-fill me-1"></i>Featured</span><?php endif; ?>
                    <span class="badge bg-<?php echo ['approved'=>'success','rejected'=>'danger','pending'=>'warning','archived'=>'secondary'][$p['status']]??'secondary'; ?>"><?php echo ucfirst($p['status']); ?></span>
                    <span class="badge bg-<?php echo getSimilarityColor(round($p['similarity_score'])); ?> ms-1"><?php echo round($p['similarity_score']); ?>% Similarity</span>
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="../actions/bookmark.php"><input type="hidden" name="project_id" value="<?php echo $pid; ?>">
                        <button class="btn btn-outline-<?php echo $isBookmarked?'warning':'secondary'; ?> btn-sm"><i class="bi bi-bookmark<?php echo $isBookmarked?'-fill':''; ?>"></i></button></form>
                    <?php if ($p['status']==='approved'): ?><a href="../actions/download.php?id=<?php echo $pid; ?>" class="btn btn-primary-custom btn-sm"><i class="bi bi-download me-1"></i>Download</a><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-8">
                <!-- Abstract -->
                <div class="card shadow-sm mb-4"><div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-text-paragraph me-2"></i>Abstract</h5>
                    <p style="line-height:1.8;"><?php echo nl2br(htmlspecialchars($p['abstract'])); ?></p>
                    <?php if ($p['keywords']): ?><hr><h6 class="fw-bold">Keywords</h6><div class="d-flex flex-wrap gap-2">
                        <?php foreach (explode(',', $p['keywords']) as $kw): ?><span class="badge bg-light text-dark border px-3 py-2"><?php echo htmlspecialchars(trim($kw)); ?></span><?php endforeach; ?></div><?php endif; ?>
                </div></div>

                <!-- PDF Preview -->
                <?php if ($p['status']==='approved'): ?>
                <div class="card shadow-sm mb-4"><div class="card-body p-0">
                    <iframe src="../uploads/<?php echo htmlspecialchars($p['file_path']); ?>" style="width:100%;height:500px;border:none;border-radius:12px;"></iframe>
                </div></div>
                <?php endif; ?>

                <!-- Rejection Notes -->
                <?php if ($p['status']==='rejected' && $p['approval_notes']): ?>
                <div class="alert alert-danger"><h6 class="fw-bold"><i class="bi bi-x-circle me-2"></i>Rejection Reason</h6><p class="mb-0"><?php echo htmlspecialchars($p['approval_notes']); ?></p>
                <?php if ($p['ab_fn']): ?><small class="text-muted">By: <?php echo htmlspecialchars($p['ab_fn'].' '.$p['ab_ln']); ?> on <?php echo date('M d, Y', strtotime($p['approved_at'])); ?></small><?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Reviews -->
                <div class="card shadow-sm mb-4"><div class="card-header bg-white py-3 d-flex justify-content-between align-items-center"><h6 class="mb-0 fw-bold"><i class="bi bi-star me-2"></i>Reviews (<?php echo $avgR['cnt'] ?? 0; ?>)</h6>
                    <?php if ($avgR['cnt'] > 0): ?><span class="text-warning"><?php for ($i=1;$i<=5;$i++) echo '<i class="bi bi-star'.($i<=round($avgR['avg'])?'-fill':'').'"></i>'; ?> <small class="text-muted"><?php echo round($avgR['avg'],1); ?>/5</small></span><?php endif; ?></div>
                <div class="card-body">
                    <?php if ($p['status']==='approved'): ?>
                    <form action="../actions/review.php" method="POST" class="mb-3 pb-3 border-bottom">
                        <input type="hidden" name="project_id" value="<?php echo $pid; ?>">
                        <div class="mb-2"><label class="form-label fw-bold small">Rate this project</label>
                            <div class="rating-stars d-flex gap-1"><?php for ($i=1;$i<=5;$i++): ?><label><input type="radio" name="rating" value="<?php echo $i; ?>" class="d-none" required><i class="bi bi-star fs-5 text-muted" style="cursor:pointer;" data-star="<?php echo $i; ?>"></i></label><?php endfor; ?></div></div>
                        <textarea class="form-control mb-2" name="comment" rows="2" placeholder="Optional comment..."></textarea>
                        <button type="submit" class="btn btn-primary-custom btn-sm">Submit Review</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($reviews->num_rows > 0): while ($r = $reviews->fetch_assoc()): ?>
                        <div class="mb-3 pb-2 border-bottom"><div class="d-flex justify-content-between"><strong class="small"><?php echo htmlspecialchars($r['first_name'].' '.$r['last_name']); ?></strong>
                            <span class="text-warning small"><?php for ($i=1;$i<=5;$i++) echo '<i class="bi bi-star'.($i<=$r['rating']?'-fill':'').'"></i>'; ?></span></div>
                            <?php if ($r['comment']): ?><p class="small mb-0 mt-1"><?php echo htmlspecialchars($r['comment']); ?></p><?php endif; ?>
                            <small class="text-muted"><?php echo timeAgo($r['created_at']); ?></small></div>
                    <?php endwhile; else: ?><p class="text-muted small mb-0">No reviews yet.</p><?php endif; ?>
                </div></div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <div class="card shadow-sm mb-4"><div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Details</h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-2"><strong>Author:</strong> <?php echo htmlspecialchars($p['author']); ?></li>
                        <li class="mb-2"><strong>Student:</strong> <?php echo htmlspecialchars(($p['s_fn']??'').' '.($p['s_ln']??'')); ?></li>
                        <?php if ($p['sv_fn']): ?><li class="mb-2"><strong>Supervisor:</strong> <?php echo htmlspecialchars($p['sv_fn'].' '.$p['sv_ln']); ?></li><?php endif; ?>
                        <li class="mb-2"><strong>Department:</strong> <?php echo htmlspecialchars($p['dept_name']??'—'); ?></li>
                        <li class="mb-2"><strong>Session:</strong> <?php echo htmlspecialchars($p['session_name']??'—'); ?></li>
                        <li class="mb-2"><strong>Type:</strong> <?php echo ucfirst($p['project_type']); ?></li>
                        <li class="mb-2"><strong>File Size:</strong> <?php echo round($p['file_size']/1024/1024, 1); ?> MB</li>
                        <li class="mb-2"><strong>Views:</strong> <?php echo $p['view_count']; ?></li>
                        <li class="mb-2"><strong>Downloads:</strong> <?php echo $p['download_count']; ?></li>
                        <li class="mb-0"><strong>Submitted:</strong> <?php echo date('M d, Y', strtotime($p['created_at'])); ?></li>
                    </ul>
                </div></div>

                <!-- Similarity Report -->
                <?php if ($simChecks->num_rows > 0): ?>
                <div class="card shadow-sm mb-4"><div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="bi bi-diagram-3 me-2"></i>Similarity Report</h6>
                    <?php while ($sc = $simChecks->fetch_assoc()): ?>
                        <div class="mb-2 pb-2 border-bottom"><small class="fw-medium"><?php echo htmlspecialchars(substr($sc['compared_title'],0,50)); ?></small>
                            <div class="d-flex gap-2 mt-1"><span class="badge bg-<?php echo getSimilarityColor(round($sc['overall_score'])); ?>"><?php echo round($sc['overall_score']); ?>%</span>
                            <small class="text-muted">T:<?php echo round($sc['title_similarity']); ?>% A:<?php echo round($sc['abstract_similarity']); ?>% K:<?php echo round($sc['keyword_similarity']); ?>%</small></div></div>
                    <?php endwhile; ?>
                </div></div>
                <?php endif; ?>

                <!-- Citation -->
                <div class="card shadow-sm"><div class="card-body">
                    <h6 class="fw-bold mb-2"><i class="bi bi-quote me-2"></i>Cite (APA)</h6>
                    <p class="small mb-0" style="line-height:1.6;"><?php echo generateCitation($p); ?></p>
                </div></div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.rating-stars i').forEach(star => {
    star.addEventListener('click', function() {
        const val = this.dataset.star;
        this.closest('.rating-stars').querySelectorAll('i').forEach((s, i) => {
            s.className = 'bi ' + (i < val ? 'bi-star-fill text-warning' : 'bi-star text-muted') + ' fs-5';
        });
        this.previousElementSibling.checked = true;
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
