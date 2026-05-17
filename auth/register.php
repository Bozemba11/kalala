<?php
// ============================================================
// auth/register.php
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) { header("Location: " . APP_URL); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $errors['_general'] = "Invalid request."; }
    else {
        $name   = sanitize($_POST['full_name']  ?? '');
        $email  = sanitize($_POST['email']      ?? '');
        $sid    = sanitize($_POST['student_id'] ?? '');
        $phone  = sanitize($_POST['phone']      ?? '');
        $role   = in_array($_POST['role'] ?? '', ['student','staff']) ? $_POST['role'] : 'student';
        $pass   = $_POST['password']   ?? '';
        $pass2  = $_POST['password2']  ?? '';

        if (strlen($name)  < 3)  $errors['full_name'] = "Full name is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Valid email required.";
        if (strlen($pass)  < 8)  $errors['password'] = "Password must be at least 8 characters.";
        if ($pass !== $pass2)    $errors['password2'] = "Passwords do not match.";

        if (empty($errors)) {
            // Check email unique
            $chk = db()->prepare("SELECT id FROM users WHERE email=?");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errors['email'] = "An account with this email already exists.";
            } else {
                db()->prepare("INSERT INTO users (full_name,email,password,student_id,phone,role) VALUES (?,?,?,?,?,?)")
                    ->execute([$name, $email, hash_password($pass), $sid, $phone, $role]);
                set_flash('success', 'Account created! Please log in.');
                header("Location: " . APP_URL . "/auth/login.php"); exit;
            }
        }
    }
}

$page_title = 'Register';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card shadow">
      <div class="card-body p-4">
        <h4 class="mb-4 text-center"><i class="ti ti-user-plus me-1"></i>Create Account</h4>
        <?php if (!empty($errors['_general'])): ?><div class="alert alert-danger"><?= e($errors['_general']) ?></div><?php endif; ?>
        <form method="POST" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label for="regName" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="full_name" id="regName" class="form-control <?= field_error('full_name', $errors) ?>" value="<?= e($_POST['full_name'] ?? '') ?>" required>
            <div class="invalid-feedback"><?= field_error_text('full_name', $errors) ?: 'Please enter your full name.' ?></div>
          </div>
          <div class="mb-3">
            <label for="regEmail" class="form-label">University Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="regEmail" class="form-control <?= field_error('email', $errors) ?>" value="<?= e($_POST['email'] ?? '') ?>" required>
            <div class="invalid-feedback"><?= field_error_text('email', $errors) ?: 'Please enter a valid email address.' ?></div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col">
              <label for="regStudentId" class="form-label">Registration Number</label>
              <input type="text" name="student_id" id="regStudentId" class="form-control" placeholder="ARD/XXXX/YYYY" value="<?= e($_POST['student_id'] ?? '') ?>">
            </div>
            <div class="col">
              <label for="regPhone" class="form-label">Phone</label>
              <input type="text" name="phone" id="regPhone" class="form-control" placeholder="+255..." value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
          </div>
          <div class="mb-3">
            <label for="regRole" class="form-label">Role <span class="text-danger">*</span></label>
            <select name="role" id="regRole" class="form-select">
              <option value="student" <?= ($_POST['role']??'student')==='student'?'selected':'' ?>>Student</option>
              <option value="staff"   <?= ($_POST['role']??'')==='staff'?'selected':'' ?>>Staff</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="regPassword" class="form-label">Password <span class="text-danger">*</span></label>
            <input type="password" name="password" id="regPassword" class="form-control <?= field_error('password', $errors) ?>" required minlength="8">
            <div class="invalid-feedback"><?= field_error_text('password', $errors) ?: 'Password must be at least 8 characters.' ?></div>
          </div>
          <div class="mb-3">
            <label for="regPassword2" class="form-label">Confirm Password <span class="text-danger">*</span></label>
            <input type="password" name="password2" id="regPassword2" class="form-control <?= field_error('password2', $errors) ?>" required>
            <div class="invalid-feedback"><?= field_error_text('password2', $errors) ?: 'Please confirm your password.' ?></div>
          </div>
          <button type="submit" class="btn btn-primary w-100">Create Account</button>
        </form>
        <p class="text-center mt-3 mb-0 small">
          Already have an account? <a href="<?= APP_URL ?>/auth/login.php">Login here</a>
        </p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
