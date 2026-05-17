<?php
if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}
// ============================================================
// includes/auth.php — Session & role helpers
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

start_session();

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

function is_logged_in(): bool {
    start_session();
    return isset($_SESSION['user_id']);
}

function current_user(): ?array {
    start_session();
    if (!isset($_SESSION['user_id'])) return null;
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function require_login(string $redirect = '/auth/login.php'): void {
    if (!is_logged_in()) {
        header("Location: " . APP_URL . $redirect);
        exit;
    }
}

function require_role(string|array $roles): void {
    require_login();
    $user = current_user();
    $roles = (array) $roles;
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die("Access denied.");
    }
}

function is_login_locked(): bool {
    start_session();
    return !empty($_SESSION['login_locked_until']) && time() < $_SESSION['login_locked_until'];
}

function login_lock_expires(): int {
    start_session();
    return $_SESSION['login_locked_until'] ?? 0;
}

function register_login_attempt(bool $success = false): void {
    start_session();
    if ($success) {
        clear_login_attempts();
        return;
    }
    $attempts = ($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_locked_until'] = time() + 900; // 15 minutes
    }
}

function clear_login_attempts(): void {
    start_session();
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
}

function login_user(array $user): void {
    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    clear_login_attempts();
}

function logout_user(): void {
    start_session();
    $_SESSION = [];
    session_destroy();
}

function hash_password(string $plain): string {
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verify_password(string $plain, string $hash): bool {
    return password_verify($plain, $hash);
}
