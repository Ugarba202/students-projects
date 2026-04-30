
<?php if (!isset($isAuthPage) || !$isAuthPage): ?>
</main>
<!-- End Main Content -->

<!-- Footer -->
<footer class="footer-custom mt-auto py-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="/project-repository/assets/images/iaiict-logo.png" alt="IAIICT" class="footer-logo">
                <div>
                    <p class="mb-0 fw-semibold">Student Project Repository</p>
                    <p class="mb-0 small opacity-75">IAIICT, Ahmadu Bello University, Zaria</p>
                </div>
            </div>
            <p class="mb-0 small opacity-75">
                &copy; <?php echo date('Y'); ?> Iya Abubakar Institute of ICT. All rights reserved.
            </p>
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript -->
<script src="/project-repository/assets/js/script.js"></script>

</body>
</html>
