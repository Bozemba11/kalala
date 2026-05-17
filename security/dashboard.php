<?php
// ============================================================
// security/dashboard.php — Security Officer Panel
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_role(['security','admin']);
$pdo = db();

// Log a physically held item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_custody']) && verify_csrf()) {
    try {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $pdo->prepare("UPDATE items SET status='claimed' WHERE id=? AND status='open'")->execute([$item_id]);

        // Notify the reporter (who found the item)
        $item_row = $pdo->prepare("SELECT user_id, title FROM items WHERE id=?");
        $item_row->execute([$item_id]);
        $item_info = $item_row->fetch();
        if ($item_info) {
            add_notification($item_info['user_id'],
                "The found item '{$item_info['title']}' has been moved to security custody.",
                "/pages/item_detail.php?id=$item_id"
            );
            $reporter = $pdo->prepare("SELECT email, full_name FROM users WHERE id=?");
            $reporter->execute([$item_info['user_id']]);
            $r = $reporter->fetch();
            if ($r) {
                require_once __DIR__ . '/../includes/mailer.php';
                notify_custody($r['email'], $r['full_name'], $item_info['title'], $item_id);
            }
        }
        set_flash('success', 'Item marked as in custody.');
    } catch (\PDOException $e) {
        log_exception($e);
        set_flash('error', 'Something went wrong. Please try again.');
    }
    header("Location: " . APP_URL . "/security/dashboard.php"); exit;
}

// Items currently open/found
$found_items = $pdo->query("
    SELECT i.*, c.name AS cat_name, l.name AS loc_name, u.full_name AS reporter
    FROM items i
    JOIN categories c ON c.id=i.category_id
    JOIN locations  l ON l.id=i.location_id
    JOIN users      u ON u.id=i.user_id
    WHERE i.type='found' AND i.status='open'
    ORDER BY i.created_at DESC
")->fetchAll();

// Items in custody awaiting resolution
$claimed_items = $pdo->query("
    SELECT i.*, c.name AS cat_name, l.name AS loc_name, u.full_name AS reporter
    FROM items i
    JOIN categories c ON c.id=i.category_id
    JOIN locations  l ON l.id=i.location_id
    JOIN users      u ON u.id=i.user_id
    WHERE i.status='claimed'
    ORDER BY i.updated_at DESC
")->fetchAll();

// Handle resolve item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve' && verify_csrf()) {
    try {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $pdo->prepare("UPDATE items SET status='resolved' WHERE id=? AND status='claimed'")->execute([$item_id]);
        // Notify the reporter
        $item_row = $pdo->prepare("SELECT user_id, title FROM items WHERE id=?");
        $item_row->execute([$item_id]);
        $item_info = $item_row->fetch();
        if ($item_info) {
            add_notification($item_info['user_id'],
                "Your item '{$item_info['title']}' has been marked as resolved.",
                "/pages/item_detail.php?id=$item_id"
            );
        }
        set_flash('success', 'Item marked as resolved.');
    } catch (\PDOException $e) {
        log_exception($e);
        set_flash('error', 'Something went wrong. Please try again.');
    }
    header("Location: " . APP_URL . "/security/dashboard.php"); exit;
}

$page_title = 'Security Panel';
require_once __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-4"><i class="ti ti-shield me-1"></i>Security Officer Panel</h4>

<h6 class="text-muted mb-2"><i class="ti ti-circle-check me-1"></i>Uncollected Found Items</h6>
<p class="text-muted small">Items reported as found and currently open. Take them into custody.</p>
<div class="table-responsive mb-4">
  <table class="table table-hover align-middle">
    <thead class="table-light">
      <tr><th>Item</th><th>Category</th><th>Location</th><th>Reporter</th><th>Date</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php foreach ($found_items as $item): ?>
    <tr>
      <td>
        <a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>"><?= e($item['title']) ?></a>
      </td>
      <td><?= e($item['cat_name']) ?></td>
      <td><?= e($item['loc_name']) ?></td>
      <td><?= e($item['reporter']) ?></td>
      <td><?= fmt_date($item['date_occurred']) ?></td>
      <td>
        <form method="POST" class="d-inline" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
          <button type="submit" name="mark_custody" class="btn btn-sm btn-warning"
            data-confirm="Mark this item as in custody?"><i class="ti ti-shield me-1"></i>In Custody</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($found_items)): ?>
      <tr><td colspan="6" class="text-center text-muted py-4">No open found items.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<h6 class="text-muted mb-2"><i class="ti ti-rosette me-1"></i>Items in Custody — Awaiting Collection</h6>
<p class="text-muted small">Items marked as claimed. Mark as resolved once the owner has collected them.</p>
<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead class="table-light">
      <tr><th>Item</th><th>Category</th><th>Location</th><th>Reporter</th><th>Date</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php foreach ($claimed_items as $item): ?>
    <tr>
      <td><a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>"><?= e($item['title']) ?></a></td>
      <td><?= e($item['cat_name']) ?></td>
      <td><?= e($item['loc_name']) ?></td>
      <td><?= e($item['reporter']) ?></td>
      <td><?= fmt_date($item['date_occurred']) ?></td>
      <td>
        <form method="POST" class="d-inline" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
          <input type="hidden" name="action" value="resolve">
          <button type="submit" class="btn btn-sm btn-success"
            data-confirm="Mark this item as resolved? The owner has collected it."><i class="ti ti-rosette me-1"></i>Mark Resolved</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($claimed_items)): ?>
      <tr><td colspan="6" class="text-center text-muted py-4">No items currently in custody.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
