<?php
// ============================================================
// includes/header.php — HTML <head> + navbar
// ============================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$user  = current_user();
$notif = $user ? unread_count($user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? APP_NAME) ?> | ARU Lost &amp; Found</title>
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Tabler Icons -->
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css" rel="stylesheet">
  <!-- Custom -->
  <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm" role="navigation" aria-label="Main navigation">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= APP_URL ?>" aria-label="ARU Lost & Found Home">
      <i class="ti ti-search me-1"></i> ARU Lost &amp; Found
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/index.php" <?= basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? 'aria-current="page"' : '' ?>>Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/pages/browse.php" <?= strpos($_SERVER['SCRIPT_NAME'], '/pages/browse.php') !== false ? 'aria-current="page"' : '' ?>>Browse Items</a></li>
        <?php if ($user): ?>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/pages/report.php" <?= strpos($_SERVER['SCRIPT_NAME'], '/pages/report.php') !== false ? 'aria-current="page"' : '' ?>>Report Item</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/pages/my_reports.php" <?= strpos($_SERVER['SCRIPT_NAME'], '/pages/my_reports.php') !== false ? 'aria-current="page"' : '' ?>>My Reports</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if ($user): ?>
          <li class="nav-item me-2">
            <a class="nav-link position-relative" href="<?= APP_URL ?>/pages/notifications.php" aria-label="Notifications<?= $notif > 0 ? " ($notif unread)" : '' ?>">
              <i class="ti ti-bell fs-5"></i>
              <?php if ($notif > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" aria-label="<?= $notif ?> unread notifications"><?= $notif ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" id="userDropdown">
              <i class="ti ti-user-circle me-1" aria-hidden="true"></i><?= e($user['full_name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
              <li><span class="dropdown-item-text text-muted small"><?= e(ucfirst($user['role'])) ?></span></li>
              <li><hr class="dropdown-divider"></li>
              <?php if (in_array($user['role'], ['admin'])): ?>
              <li><a class="dropdown-item" href="<?= APP_URL ?>/admin/dashboard.php"><i class="ti ti-layout-dashboard me-1" aria-hidden="true"></i>Admin Panel</a></li>
              <?php endif; ?>
              <?php if ($user['role'] === 'security'): ?>
              <li><a class="dropdown-item" href="<?= APP_URL ?>/security/dashboard.php"><i class="ti ti-shield me-1" aria-hidden="true"></i>Security Panel</a></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="<?= APP_URL ?>/auth/logout.php"><i class="ti ti-logout me-1" aria-hidden="true"></i>Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-outline-light me-2 btn-sm" href="<?= APP_URL ?>/auth/login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-light btn-sm" href="<?= APP_URL ?>/auth/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4" id="main-content">
<?= flash_html() ?>
