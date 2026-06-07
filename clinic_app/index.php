<?php
// ============================================================
// index.php — Home / Landing Page
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

startSession();
$pageTitle = 'Home';
require_once 'includes/header.php';
?>

<!-- ── Hero Banner ───────────────────────────────────────── -->
<div class="hero">
    <i class="bi bi-heart-pulse-fill display-3 mb-3 d-block"></i>
    <h1>Welcome to VetMS</h1>
    <p class="mb-4">A simple, clean appointment management system for veterinary staff.</p>

    <?php if (isLoggedIn()): ?>
        <a href="dashboard.php" class="btn btn-light btn-lg me-2">
            <i class="bi bi-speedometer2 me-1"></i>Go to Dashboard
        </a>
        <a href="appointments.php" class="btn btn-outline-light btn-lg">
            <i class="bi bi-calendar-check me-1"></i>Appointments
        </a>
    <?php else: ?>
        <a href="login.php" class="btn btn-light btn-lg me-2">
            <i class="bi bi-box-arrow-in-right me-1"></i>Login
        </a>
        <a href="register.php" class="btn btn-outline-light btn-lg">
            <i class="bi bi-person-plus me-1"></i>Register
        </a>
    <?php endif; ?>
</div>

<!-- ── Feature Cards ─────────────────────────────────────── -->
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card h-100 text-center p-3">
            <div class="card-body">
                <i class="bi bi-calendar-plus-fill text-primary display-5 mb-3"></i>
                <h5 class="card-title fw-bold">Manage Appointments</h5>
                <p class="card-text text-muted">
                    Add, update, and delete patient appointments with ease.
                    Track status and add staff notes in one place.
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 text-center p-3">
            <div class="card-body">
                <i class="bi bi-bar-chart-fill text-success display-5 mb-3"></i>
                <h5 class="card-title fw-bold">Visual Dashboard</h5>
                <p class="card-text text-muted">
                    Get an instant overview with stats and interactive charts
                    showing monthly, weekly, and yearly appointment trends.
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 text-center p-3">
            <div class="card-body">
                <i class="bi bi-shield-lock-fill text-warning display-5 mb-3"></i>
                <h5 class="card-title fw-bold">Secure Access</h5>
                <p class="card-text text-muted">
                    Role-based login with hashed passwords and session
                    management keeps your clinic data safe.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- ── Quick Links ────────────────────────────────────────── -->
<div class="card">
    <div class="card-header bg-primary text-white">
        <i class="bi bi-link-45deg me-1"></i>Quick Links
    </div>
    <div class="card-body d-flex flex-wrap gap-2">
        <a href="login.php"        class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
        <a href="register.php"     class="btn btn-outline-primary"><i class="bi bi-person-plus me-1"></i>Register</a>
        <a href="appointments.php" class="btn btn-outline-secondary"><i class="bi bi-calendar-check me-1"></i>Appointments</a>
        <?php if (isLoggedIn()): ?>
        <a href="dashboard.php"    class="btn btn-outline-success"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
