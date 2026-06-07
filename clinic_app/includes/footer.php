    <!-- end .container main -->
</main>

<!-- ── Footer ─────────────────────────────────────────────── -->
<footer class="bg-light border-top text-muted text-center py-3 mt-5 small">
    &copy; <?= date('Y') ?> VetMS &mdash; Veterinary Appointment Management System
</footer>

<!-- Bootstrap 5 JS bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php
// Any page-level scripts can be injected via $extraJs variable
if (!empty($extraJs)) echo $extraJs;
?>
</body>
</html>
