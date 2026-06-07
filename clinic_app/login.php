<?php
// ============================================================
// login.php — User Login with Session Management
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

startSession();

// Already logged in → go to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors   = [];
$formData = ['email' => ''];

// Show message if redirected due to expired session
$reason = input('reason', 'GET');
if ($reason === 'session_expired') {
    $errors['general'] = 'Your session expired or the database was reset. Please log in again.';
}

// ── Handle form submission ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = input('email');
    $password = input('password');

    $formData['email'] = $email;

    // ── Basic field validation ────────────────────────────
    if (empty($email)) {
        $errors['email'] = 'Email address is required.';
    }
    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    }

    // ── Authenticate against DB ───────────────────────────
    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT id, full_name, password, role FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            // Generic message — don't leak whether email exists
            $errors['general'] = 'Invalid email or password. Please try again.';
        } else {
            // ── Login success — store minimal data in session ──
            session_regenerate_id(true); // prevent session fixation
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];

            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
            header('Location: dashboard.php');
            exit;
        }
    }
}

$pageTitle = 'Login';
require_once 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="card">
            <div class="card-header bg-primary text-white text-center py-3">
                <h4 class="mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>Veterinary Staff Login</h4>
            </div>
            <div class="card-body">

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($errors['general']) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" novalidate>

                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($formData['email']) ?>"
                                   placeholder="you@vetms.com"
                                   autofocus
                                   required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Your password"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePwd">
                                <i class="bi bi-eye"></i>
                            </button>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </button>
                    </div>
                </form>

                <!-- Demo credentials hint -->
                <div class="alert alert-info mt-3 small py-2">
                    <strong><i class="bi bi-info-circle me-1"></i>Demo credentials:</strong><br>
                    Email: <code>admin@vetms.com</code><br>
                    Password: <code>password123</code>
                </div>

                <hr>
                <p class="text-center mb-0 text-muted small">
                    Don't have an account?
                    <a href="register.php" class="fw-semibold">Register here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php
$extraJs = '<script>
document.getElementById("togglePwd").addEventListener("click", function () {
    const pwd  = document.getElementById("password");
    const icon = this.querySelector("i");
    if (pwd.type === "password") {
        pwd.type = "text";
        icon.className = "bi bi-eye-slash";
    } else {
        pwd.type = "password";
        icon.className = "bi bi-eye";
    }
});
</script>';
require_once 'includes/footer.php';
?>
