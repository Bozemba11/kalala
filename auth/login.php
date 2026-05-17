<?php
// ============================================================
// auth/login.php
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) { header("Location: " . APP_URL); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['_general'] = "Invalid request.";
    } elseif (is_login_locked()) {
        $errors['_general'] = "Too many failed attempts. Please try again later.";
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $stmt  = db()->prepare("SELECT * FROM users WHERE email=? AND is_active=1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && verify_password($pass, $user['password'])) {
            login_user($user);
            $dest = match($user['role']) {
                'admin'    => APP_URL . '/admin/dashboard.php',
                'security' => APP_URL . '/security/dashboard.php',
                default    => APP_URL . '/index.php',
            };
            header("Location: $dest"); exit;
        }

        register_login_attempt(false);
        $errors['password'] = "Invalid email or password.";
    }
}

$page_title = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card shadow">
      <div class="card-body p-4">
        <h4 class="mb-4 text-center"><i class="ti ti-lock me-1"></i>Sign In</h4>
        <?php if (!empty($errors['_general'])): ?><div class="alert alert-danger"><?= e($errors['_general']) ?></div><?php endif; ?>
        <form method="POST" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label for="loginEmail" class="form-label">University Email</label>
            <input type="email" name="email" id="loginEmail" class="form-control" required autofocus>
            <div class="invalid-feedback">Please enter your university email.</div>
          </div>
          <div class="mb-3">
            <label for="loginPassword" class="form-label">Password</label>
            <input type="password" name="password" id="loginPassword" class="form-control <?= field_error('password', $errors) ?>" required>
            <div class="invalid-feedback"><?= field_error_text('password', $errors) ?: 'Please enter your password.' ?></div>
          </div>
          <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
        <p class="text-center mt-3 mb-0 small">
          <a href="<?= APP_URL ?>/auth/forgot_password.php" class="text-muted">Forgot password?</a>
        </p>
        <p class="text-center mt-2 mb-0 small">
          Don't have an account? <a href="<?= APP_URL ?>/auth/register.php">Register here</a>
        </p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
