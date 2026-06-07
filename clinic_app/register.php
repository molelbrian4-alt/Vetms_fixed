<?php
// ============================================================
// register.php — User Registration
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

startSession();

// Already logged in? Redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors   = [];
$formData = ['full_name' => '', 'email' => ''];

// ── Handle form submission ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = input('full_name');
    $email    = input('email');
    $password = input('password');
    $confirm  = input('confirm_password');

    // Preserve form data for repopulation on error
    $formData = ['full_name' => $fullName, 'email' => $email];

    // ── Validation ────────────────────────────────────────
    if (empty($fullName)) {
        $errors['full_name'] = 'Full name is required.';
    } elseif (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
        $errors['full_name'] = 'Name must be between 2 and 150 characters.';
    }

    if (empty($email)) {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // ── Check email uniqueness ────────────────────────────
    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    // ── Insert user ───────────────────────────────────────
    if (empty($errors)) {
        $db   = getDB();
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $db->prepare(
            'INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, $hash]);

        setFlash('success', 'Account created successfully! Please log in.');
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Register';
require_once 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="card">
            <div class="card-header bg-primary text-white text-center py-3">
                <h4 class="mb-0"><i class="bi bi-person-plus me-2"></i>Create Staff Account</h4>
            </div>
            <div class="card-body">

                <form method="POST" action="register.php" novalidate>

                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text"
                                   id="full_name"
                                   name="full_name"
                                   class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($formData['full_name']) ?>"
                                   placeholder="Dr. Jane Smith"
                                   maxlength="150"
                                   required>
                            <?php if (isset($errors['full_name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['full_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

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
                                   required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Min. 8 characters"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePwd"
                                    title="Show/hide password">
                                <i class="bi bi-eye"></i>
                            </button>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password"
                                   id="confirm_password"
                                   name="confirm_password"
                                   class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Repeat password"
                                   required>
                            <?php if (isset($errors['confirm_password'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-1"></i>Register
                        </button>
                    </div>
                </form>

                <hr>
                <p class="text-center mb-0 text-muted small">
                    Already have an account?
                    <a href="login.php" class="fw-semibold">Login here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php
// Password visibility toggle script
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
