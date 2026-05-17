<?php
// ============================================================
// admin/users.php — Manage all registered users
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_role('admin');
$pdo      = db();
$admin_id = (int)$_SESSION['user_id'];

// Handle toggle active / change role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $target = (int)($_POST['user_id'] ?? 0);
    if ($target === $admin_id) { set_flash('error','You cannot modify your own account.'); }
    else {
        $action = $_POST['action'] ?? '';
        if ($action === 'toggle_active') {
            $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=?")->execute([$target]);
            set_flash('success','User status updated.');
        } elseif ($action === 'change_role') {
            $new_role = $_POST['new_role'] ?? '';
            if (in_array($new_role, ['student','staff','security','admin'])) {
                $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$new_role, $target]);
                set_flash('success','User role updated.');
            }
        }
    }
    header("Location: " . APP_URL . "/admin/users.php"); exit;
}

$q    = sanitize($_GET['q'] ?? '');
$where = $q ? "WHERE full_name LIKE ? OR email LIKE ?" : "";
$params = $q ? ["%$q%", "%$q%"] : [];

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h5><i class="ti ti-users me-1"></i>User Management</h5>
  <a href="<?= APP_URL ?>/admin/dashboard.php" class="btn btn-sm btn-outline-secondary">
    <i class="ti ti-arrow-left me-1"></i>Dashboard
  </a>
</div>

<!-- Search -->
<form method="GET" class="mb-3 d-flex gap-2" novalidate>
  <input type="text" name="q" class="form-control form-control-sm w-auto" placeholder="Search name or email…" value="<?= e($q) ?>">
  <button class="btn btn-sm btn-primary"><i class="ti ti-search me-1"></i>Search</button>
  <?php if ($q): ?><a href="?" class="btn btn-sm btn-outline-secondary"><i class="ti ti-x me-1"></i>Clear</a><?php endif; ?>
</form>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Name</th><th>Email</th><th>Reg No.</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
      <tr class="<?= !$u['is_active'] ? 'table-secondary text-muted' : '' ?>">
        <td><?= e($u['full_name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['student_id'] ?? '—') ?></td>
        <td>
          <?php if ($u['id'] !== $admin_id): ?>
          <form method="POST" class="d-flex gap-1 align-items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <input type="hidden" name="action" value="change_role">
            <select name="new_role" class="form-select form-select-sm" style="width:110px"
              onchange="this.form.submit()">
              <?php foreach (['student','staff','security','admin'] as $r): ?>
                <option value="<?= $r ?>" <?= $u['role']===$r?'selected':'' ?>><?= ucfirst($r) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <?php else: ?>
            <span class="badge bg-primary">Admin (you)</span>
          <?php endif; ?>
        </td>
        <td>
          <span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>">
            <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
          </span>
        </td>
        <td><?= fmt_date($u['created_at']) ?></td>
        <td>
          <?php if ($u['id'] !== $admin_id): ?>
          <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <input type="hidden" name="action" value="toggle_active">
            <button class="btn btn-sm btn-<?= $u['is_active'] ? 'outline-danger' : 'outline-success' ?>"
              data-confirm="<?= $u['is_active'] ? 'Deactivate this user?' : 'Activate this user?' ?>">
              <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
            </button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
