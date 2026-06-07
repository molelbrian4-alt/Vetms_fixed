<?php
// ============================================================
// includes/auth.php — Session helpers & auth guards
// ============================================================

/**
 * Start the session if not already started.
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check whether the current visitor is logged in.
 */
function isLoggedIn(): bool
{
    startSession();
    return !empty($_SESSION['user_id']);
}

/**
 * Redirect to login page if not authenticated.
 * Call this at the top of every protected page.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Store a flash message (shown once on next page load).
 */
function setFlash(string $type, string $message): void
{
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear the flash message.
 * Returns null if none is set.
 */
function getFlash(): ?array
{
    startSession();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render a Bootstrap alert from a flash message array.
 */
function renderFlash(): void
{
    $flash = getFlash();
    if ($flash) {
        $cls = match($flash['type']) {
            'success' => 'success',
            'error'   => 'danger',
            'warning' => 'warning',
            default   => 'info',
        };
        echo '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">'
            . htmlspecialchars($flash['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
            . '</div>';
    }
}

/**
 * Sanitize and return a string from POST or GET, or default.
 */
function input(string $key, string $method = 'POST', string $default = ''): string
{
    $source = ($method === 'GET') ? $_GET : $_POST;
    return isset($source[$key]) ? trim($source[$key]) : $default;
}
