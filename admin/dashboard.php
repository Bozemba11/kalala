<?php
// ============================================================
// admin/dashboard.php
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

require_role('admin');
$pdo = db();

// Handle claim action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';

    // Handle resolve item (no claim lookup needed)
    if ($action === 'resolve') {
        try {
            $item_id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare("UPDATE items SET status='resolved' WHERE id=? AND status='claimed'")->execute([$item_id]);
        // Notify the item reporter
        $item_row = $pdo->prepare("SELECT user_id, title FROM items WHERE id=?");
        $item_row->execute([$item_id]);
        $item_info = $item_row->fetch();
        if ($item_info) {
            add_notification($item_info['user_id'],
                "Your item '{$item_info['title']}' has been marked as resolved.",
                "/pages/item_detail.php?id=$item_id"
            );
            $reporter = $pdo->prepare("SELECT email, full_name FROM users WHERE id=?");
            $reporter->execute([$item_info['user_id']]);
            $r = $reporter->fetch();
            if ($r) {
                require_once __DIR__ . '/../includes/mailer.php';
                notify_resolved($r['email'], $r['full_name'], $item_info['title'], $item_id);
            }
        }
        // Also notify the claimant
        $claimant_row = $pdo->prepare("
            SELECT cl.claimant_id, u.email, u.full_name
            FROM claims cl
            JOIN users u ON u.id = cl.claimant_id
            WHERE cl.item_id=? AND cl.status='approved'
            LIMIT 1
        ");
        $claimant_row->execute([$item_id]);
        $claimant = $claimant_row->fetch();
        if ($claimant) {
            add_notification($claimant['claimant_id'],
                "Your claim for this item has been finalized. Item marked as resolved.",
                "/pages/item_detail.php?id=$item_id"
            );
        }
            set_flash('success', "Item marked as resolved.");
        } catch (\PDOException $e) {
            log_exception($e);
            set_flash('error', "Something went wrong. Please try again.");
        }
        header("Location: " . APP_URL . "/admin/dashboard.php"); exit;
    }

    // Handle approve / reject
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $note     = sanitize($_POST['admin_note'] ?? '');

    $claim_row = $pdo->prepare("
        SELECT cl.*, i.title AS item_title, i.id AS item_id,
               u.email, u.full_name
        FROM claims cl
        JOIN items i ON i.id = cl.item_id
        JOIN users u ON u.id = cl.claimant_id
        WHERE cl.id = ?
    ");
    $claim_row->execute([$claim_id]);
    $claim = $claim_row->fetch();

    if ($claim) {
        try {
            if ($action === 'approve') {
                $ref = generate_ref();
                $pdo->prepare("UPDATE claims SET status='approved', reference_code=?, admin_note=? WHERE id=?")
                    ->execute([$ref, $note, $claim_id]);
                $pdo->prepare("UPDATE items SET status='claimed' WHERE id=?")
                    ->execute([$claim['item_id']]);
                add_notification($claim['claimant_id'] ?? 0,
                    "Your claim for '{$claim['item_title']}' was approved. Reference: $ref",
                    "/pages/item_detail.php?id={$claim['item_id']}"
                );
                notify_claim_approved($claim['email'], $claim['full_name'], $claim['item_title'], $ref);
                set_flash('success', "Claim approved. Reference: $ref");
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE claims SET status='rejected', admin_note=? WHERE id=?")
                    ->execute([$note, $claim_id]);
                add_notification($claim['claimant_id'] ?? 0,
                    "Your claim for '{$claim['item_title']}' was not approved. Reason: " . ($note ?: 'Insufficient proof provided.'),
                    "/pages/item_detail.php?id={$claim['item_id']}"
                );
                notify_claim_rejected($claim['email'], $claim['full_name'], $claim['item_title'], $note ?: 'Insufficient proof provided.');
                set_flash('warning', "Claim rejected.");
            }
        } catch (\PDOException $e) {
            log_exception($e);
            set_flash('error', "Something went wrong processing the claim. Please try again.");
        }
        header("Location: " . APP_URL . "/admin/dashboard.php"); exit;
    }
}

// Stats
$stats = get_item_stats();

$pending_claims = $pdo->query("
    SELECT cl.*, i.title AS item_title, i.type AS item_type,
           u.full_name AS claimant_name, u.email AS claimant_email,
           u.student_id
    FROM claims cl
    JOIN items i ON i.id = cl.item_id
    JOIN users u ON u.id = cl.claimant_id
    WHERE cl.status = 'pending'
    ORDER BY cl.created_at ASC
")->fetchAll();

$claimed_items = $pdo->query("
    SELECT i.*, c.name AS cat_name, l.name AS loc_name, u.full_name AS reporter
    FROM items i
    JOIN categories c ON c.id=i.category_id
    JOIN locations  l ON l.id=i.location_id
    JOIN users      u ON u.id=i.user_id
    WHERE i.status='claimed'
    ORDER BY i.updated_at DESC
")->fetchAll();

$recent_items = $pdo->query("
    SELECT i.*, c.name AS cat_name, l.name AS loc_name, u.full_name AS reporter
    FROM items i
    JOIN categories c ON c.id=i.category_id
    JOIN locations  l ON l.id=i.location_id
    JOIN users      u ON u.id=i.user_id
    ORDER BY i.created_at DESC LIMIT 10
")->fetchAll();

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h4><i class="ti ti-layout-dashboard me-1"></i>Admin Dashboard</h4>
  <a href="<?= APP_URL ?>/admin/users.php" class="btn btn-sm btn-outline-primary"><i class="ti ti-users me-1"></i>Manage Users</a>
</div>

<!-- Stats row -->
<div class="row g-3 mb-4">
  <?php foreach ([
    ['Lost Open',    $stats['lost_open'],  'danger',  'ti-alert-circle'],
    ['Found Open',   $stats['found_open'], 'success', 'ti-circle-check'],
    ['Claimed',      $stats['claimed'],    'warning', 'ti-tag'],
    ['Resolved',     $stats['resolved'],   'primary', 'ti-rosette'],
  ] as [$label,$val,$color,$icon]): ?>
  <div class="col-md-3">
    <div class="card card-stat border-<?= $color ?> text-center py-3">
      <i class="ti <?= $icon ?> text-<?= $color ?>" style="font-size:32px"></i>
      <div class="display-6 fw-bold text-<?= $color ?>"><?= (int)$val ?></div>
      <div class="text-muted small"><?= $label ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Pending Claims -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white fw-semibold">
    <i class="ti ti-file-check me-1"></i>Pending Claims
    <span class="badge bg-danger ms-1"><?= count($pending_claims) ?></span>
  </div>
  <div class="card-body p-0">
    <?php if (empty($pending_claims)): ?>
      <p class="text-muted p-3 mb-0">No pending claims.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light"><tr>
          <th>Item</th><th>Claimant</th><th>Proof Description</th><th>Submitted</th><th>Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pending_claims as $cl): ?>
        <tr>
          <td><?= e($cl['item_title']) ?> <span class="badge bg-<?= item_type_color($cl['item_type']) ?>"><?= $cl['item_type'] ?></span></td>
          <td><?= e($cl['claimant_name']) ?><br><small class="text-muted"><?= e($cl['student_id'] ?? '') ?></small></td>
          <td><small><?= e(substr($cl['proof_description'],0,100)) ?>…</small></td>
          <td><small><?= fmt_date($cl['created_at']) ?></small></td>
          <td>
            <button class="btn btn-xs btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#claimModal<?= $cl['id'] ?>">Review</button>
          </td>
        </tr>
        <!-- Modal -->
        <div class="modal fade" id="claimModal<?= $cl['id'] ?>" tabindex="-1">
          <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header"><h5 class="modal-title">Review Claim</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <p><strong>Item:</strong> <?= e($cl['item_title']) ?></p>
                <p><strong>Claimant:</strong> <?= e($cl['claimant_name']) ?> (<?= e($cl['claimant_email']) ?>)</p>
                <p><strong>Proof:</strong><br><?= nl2br(e($cl['proof_description'])) ?></p>
                <?php if ($cl['proof_image']): ?>
                  <img src="<?= APP_URL ?>/uploads/claims/<?= e($cl['proof_image']) ?>" class="img-fluid img-thumbnail mt-2">
                <?php endif; ?>
                <form method="POST" class="mt-3" novalidate>
                  <?= csrf_field() ?>
                  <input type="hidden" name="claim_id" value="<?= $cl['id'] ?>">
                  <div class="mb-2">
                    <label for="adminNote<?= $cl['id'] ?>" class="form-label small">Admin Note (reason for rejection etc.)</label>
                    <textarea name="admin_note" id="adminNote<?= $cl['id'] ?>" class="form-control form-control-sm" rows="2"></textarea>
                  </div>
                  <div class="d-flex gap-2">
                    <button type="submit" name="action" value="approve" class="btn btn-success btn-sm"><i class="ti ti-check me-1"></i>Approve</button>
                    <button type="submit" name="action" value="reject"  class="btn btn-danger btn-sm"><i class="ti ti-x me-1"></i>Reject</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Claimed Items (awaiting collection) -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white fw-semibold">
    <i class="ti ti-tag me-1"></i>Claimed Items — Awaiting Collection
    <span class="badge bg-warning ms-1"><?= count($claimed_items) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead class="table-light"><tr>
        <th>Title</th><th>Category</th><th>Location</th><th>Reporter</th><th>Date</th><th>Action</th>
      </tr></thead>
      <tbody>
      <?php foreach ($claimed_items as $row): ?>
      <tr>
        <td><a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $row['id'] ?>"><?= e($row['title']) ?></a></td>
        <td><?= e($row['cat_name']) ?></td>
        <td><?= e($row['loc_name']) ?></td>
        <td><?= e($row['reporter']) ?></td>
        <td><?= fmt_date($row['date_occurred']) ?></td>
        <td>
          <form method="POST" class="d-inline" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
            <button type="submit" name="action" value="resolve" class="btn btn-sm btn-success"
              data-confirm="Mark this item as resolved? The claimant has collected it."><i class="ti ti-rosette me-1"></i>Mark Resolved</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($claimed_items)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No claimed items awaiting collection.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Recent Reports -->
<div class="card shadow-sm">
  <div class="card-header bg-white fw-semibold"><i class="ti ti-list me-1"></i>Recent Reports</div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead class="table-light"><tr>
        <th>Title</th><th>Type</th><th>Category</th><th>Location</th><th>Reporter</th><th>Date</th><th>Status</th>
      </tr></thead>
      <tbody>
      <?php foreach ($recent_items as $row): ?>
      <tr>
        <td><a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $row['id'] ?>"><?= e($row['title']) ?></a></td>
        <td><span class="badge bg-<?= item_type_color($row['type']) ?>"><?= $row['type'] ?></span></td>
        <td><?= e($row['cat_name']) ?></td>
        <td><?= e($row['loc_name']) ?></td>
        <td><?= e($row['reporter']) ?></td>
        <td><?= fmt_date($row['date_occurred']) ?></td>
        <td><span class="badge bg-<?= item_status_color($row['status']) ?>"><?= $row['status'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
