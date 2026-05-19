<?php
// ============================================================
// admin/dashboard.php — Operations / Management Dashboard
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

require_role('admin');
$pdo = db();

// ── Handle POST actions ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_custody') {
        try {
            $item_id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare("UPDATE items SET status='claimed' WHERE id=? AND status='open'")->execute([$item_id]);
            $item_row = $pdo->prepare("SELECT user_id, title FROM items WHERE id=?");
            $item_row->execute([$item_id]);
            $item_info = $item_row->fetch();
            if ($item_info) {
                add_notification($item_info['user_id'], "Found item '{$item_info['title']}' moved to custody.", "/pages/item_detail.php?id=$item_id");
                $reporter = $pdo->prepare("SELECT email, full_name FROM users WHERE id=?");
                $reporter->execute([$item_info['user_id']]);
                $r = $reporter->fetch();
                if ($r) notify_custody($r['email'], $r['full_name'], $item_info['title'], $item_id);
            }
            set_flash('success', 'Item moved to custody.');
        } catch (\PDOException $e) { log_exception($e); set_flash('error', 'Something went wrong.'); }
        header("Location: " . APP_URL . "/admin/dashboard.php"); exit;
    }

    if ($action === 'resolve') {
        try {
            $item_id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare("UPDATE items SET status='resolved' WHERE id=? AND status='claimed'")->execute([$item_id]);
            $item_row = $pdo->prepare("SELECT user_id, title FROM items WHERE id=?");
            $item_row->execute([$item_id]);
            $item_info = $item_row->fetch();
            if ($item_info) {
                add_notification($item_info['user_id'], "Item '{$item_info['title']}' marked resolved.", "/pages/item_detail.php?id=$item_id");
                $reporter = $pdo->prepare("SELECT email, full_name FROM users WHERE id=?");
                $reporter->execute([$item_info['user_id']]);
                $r = $reporter->fetch();
                if ($r) notify_resolved($r['email'], $r['full_name'], $item_info['title'], $item_id);
            }
            set_flash('success', 'Item marked resolved.');
        } catch (\PDOException $e) { log_exception($e); set_flash('error', 'Error.'); }
        header("Location: " . APP_URL . "/admin/dashboard.php"); exit;
    }

    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $note     = sanitize($_POST['admin_note'] ?? '');
    $claim_row = $pdo->prepare("
        SELECT cl.*, i.title AS item_title, i.id AS item_id, u.email, u.full_name
        FROM claims cl JOIN items i ON i.id = cl.item_id JOIN users u ON u.id = cl.claimant_id
        WHERE cl.id = ?
    ");
    $claim_row->execute([$claim_id]);
    $claim = $claim_row->fetch();

    if ($claim) {
        try {
            if ($action === 'approve') {
                $ref = generate_ref();
                $pdo->prepare("UPDATE claims SET status='approved', reference_code=?, admin_note=? WHERE id=?")->execute([$ref, $note, $claim_id]);
                $pdo->prepare("UPDATE items SET status='claimed' WHERE id=?")->execute([$claim['item_id']]);
                add_notification($claim['claimant_id'], "Claim for '{$claim['item_title']}' approved. Ref: $ref", "/pages/item_detail.php?id={$claim['item_id']}");
                notify_claim_approved($claim['email'], $claim['full_name'], $claim['item_title'], $ref);
                set_flash('success', "Approved. Ref: $ref");
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE claims SET status='rejected', admin_note=? WHERE id=?")->execute([$note, $claim_id]);
                add_notification($claim['claimant_id'], "Claim for '{$claim['item_title']}' rejected.", "/pages/item_detail.php?id={$claim['item_id']}");
                notify_claim_rejected($claim['email'], $claim['full_name'], $claim['item_title'], $note ?: 'Insufficient proof.');
                set_flash('warning', 'Claim rejected.');
            }
        } catch (\PDOException $e) { log_exception($e); set_flash('error', 'Error processing claim.'); }
        header("Location: " . APP_URL . "/admin/dashboard.php"); exit;
    }
}

// ── Data ──
$stats = get_item_stats();

$pending_claims = $pdo->query("
    SELECT cl.*, i.title AS item_title, i.type AS item_type, i.status AS item_status,
           u.full_name AS claimant_name, u.email AS claimant_email, u.student_id
    FROM claims cl JOIN items i ON i.id = cl.item_id JOIN users u ON u.id = cl.claimant_id
    WHERE cl.status = 'pending' ORDER BY cl.created_at ASC
")->fetchAll();

$custody_items = $pdo->query("
    SELECT i.id, i.title, i.status, i.updated_at, c.name AS cat_name, l.name AS loc_name,
           u.full_name AS reporter
    FROM items i JOIN categories c ON c.id=i.category_id JOIN locations l ON l.id=i.location_id JOIN users u ON u.id=i.user_id
    WHERE i.status = 'claimed' ORDER BY i.updated_at DESC LIMIT 10
")->fetchAll();

$recent_lost = $pdo->query("
    SELECT i.id, i.title, i.type, i.status, i.created_at, c.name AS cat_name, l.name AS loc_name, u.full_name AS reporter
    FROM items i JOIN categories c ON c.id=i.category_id JOIN locations l ON l.id=i.location_id JOIN users u ON u.id=i.user_id
    WHERE i.type='lost' ORDER BY i.created_at DESC LIMIT 8
")->fetchAll();

$recent_found = $pdo->query("
    SELECT i.id, i.title, i.type, i.status, i.created_at, c.name AS cat_name, l.name AS loc_name, u.full_name AS reporter
    FROM items i JOIN categories c ON c.id=i.category_id JOIN locations l ON l.id=i.location_id JOIN users u ON u.id=i.user_id
    WHERE i.type='found' ORDER BY i.created_at DESC LIMIT 8
")->fetchAll();

$activity = $pdo->query("
    SELECT i.id, i.title, i.type, i.status, i.created_at, l.name AS loc_name
    FROM items i JOIN locations l ON l.id = i.location_id
    ORDER BY i.created_at DESC LIMIT 15
")->fetchAll();

$chart_categories = $pdo->query("SELECT c.name, COUNT(i.id) AS count FROM categories c LEFT JOIN items i ON i.category_id = c.id GROUP BY c.id, c.name ORDER BY count DESC")->fetchAll();
$chart_monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%b %y') AS month, COUNT(*) AS count FROM items WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY MIN(created_at) ASC")->fetchAll();
$chart_status = $pdo->query("SELECT status, COUNT(*) AS count FROM items GROUP BY status")->fetchAll();
$chart_type = $pdo->query("SELECT type, COUNT(*) AS count FROM items GROUP BY type")->fetchAll();

$page_title = 'Dashboard';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<!-- Page header -->
<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4>Operations Dashboard</h4>
    <span class="text-muted">Lost &amp; Found Management System</span>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/admin/users.php" class="btn btn-ops"><i class="ti ti-users me-1"></i>Users</a>
    <a href="<?= APP_URL ?>/admin/export.php?type=claims" class="btn btn-ops"><i class="ti ti-download me-1"></i>Export</a>
  </div>
</div>

<!-- Status bar -->
<div class="status-bar">
  <span class="status-dot-live"></span>
  <span class="status-bar-text">System online &mdash; <strong><?= (int)$stats['lost_open'] + (int)$stats['found_open'] ?> open</strong> reports &mdash; <?= count($pending_claims) ?> pending claims &mdash; Last updated: <?= date('H:i') ?></span>
</div>

<!-- ── Metrics Row ─────────────────────────────── -->
<div class="metric-row">
  <div class="metric-card">
    <div class="metric-header">
      <span class="metric-label">Lost Open</span>
      <div class="metric-icon bg-danger-subtle-ops"><i class="ti ti-alert-circle color-danger"></i></div>
    </div>
    <div class="metric-value color-danger"><?= (int)$stats['lost_open'] ?></div>
    <div class="metric-desc">Active lost reports</div>
  </div>
  <div class="metric-card">
    <div class="metric-header">
      <span class="metric-label">Found Open</span>
      <div class="metric-icon bg-success-subtle-ops"><i class="ti ti-circle-check color-success"></i></div>
    </div>
    <div class="metric-value color-success"><?= (int)$stats['found_open'] ?></div>
    <div class="metric-desc">Awaiting claims</div>
  </div>
  <div class="metric-card">
    <div class="metric-header">
      <span class="metric-label">In Custody</span>
      <div class="metric-icon bg-warning-subtle-ops"><i class="ti ti-lock color-warning"></i></div>
    </div>
    <div class="metric-value color-warning"><?= (int)$stats['claimed'] ?></div>
    <div class="metric-desc">Held for collection</div>
  </div>
  <div class="metric-card">
    <div class="metric-header">
      <span class="metric-label">Resolved</span>
      <div class="metric-icon bg-info-subtle-ops"><i class="ti ti-checks color-info"></i></div>
    </div>
    <div class="metric-value color-info"><?= (int)$stats['resolved'] ?></div>
    <div class="metric-desc">Items returned</div>
  </div>
</div>

<!-- ── Queue: Pending Claims + Custody Items ──── -->
<div class="ops-grid">

  <!-- Pending Claims Queue -->
  <div class="panel">
    <div class="panel-header">
      <span><i class="ti ti-clock me-1" style="color:#d29922"></i>Claim Queue <span class="badge bg-warning text-dark badge-ops"><?= count($pending_claims) ?></span></span>
    </div>
    <div class="panel-body">
      <?php if (empty($pending_claims)): ?>
        <div class="ops-empty">
          <i class="ti ti-clipboard-check"></i>
          <p>No pending claims</p>
        </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table ops-table">
          <thead><tr><th>Item</th><th>Claimant</th><th>Age</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($pending_claims as $cl): ?>
          <tr>
            <td>
              <a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $cl['item_id'] ?>"><?= e($cl['item_title']) ?></a>
              <span class="badge-ops badge-ops-<?= $cl['item_type'] ?>"><?= $cl['item_type'] ?></span>
            </td>
            <td>
              <span><?= e($cl['claimant_name']) ?></span>
              <span class="text-muted d-block" style="font-size:0.72rem"><?= e($cl['student_id'] ?? '') ?></span>
            </td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= time_ago($cl['created_at']) ?></span></td>
            <td>
              <button class="btn btn-ops btn-ops-sm btn-ops-review" data-bs-toggle="modal" data-bs-target="#claimModal<?= $cl['id'] ?>">Review</button>
            </td>
          </tr>
          <div class="modal fade" id="claimModal<?= $cl['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content">
                <div class="modal-header">
                  <h6 class="modal-title">Review Claim</h6>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                  <div style="background:#0d1117;border:1px solid #30363d;border-radius:6px;padding:12px;margin-bottom:12px">
                    <div style="font-size:0.75rem;color:#484f58;text-transform:uppercase;margin-bottom:4px">Item</div>
                    <div style="color:#e6edf3;font-weight:500"><?= e($cl['item_title']) ?></div>
                  </div>
                  <div style="background:#0d1117;border:1px solid #30363d;border-radius:6px;padding:12px;margin-bottom:12px">
                    <div style="font-size:0.75rem;color:#484f58;text-transform:uppercase;margin-bottom:4px">Claimant</div>
                    <div><?= e($cl['claimant_name']) ?> <span class="text-muted">/ <?= e($cl['claimant_email']) ?></span></div>
                    <div class="text-muted" style="font-size:0.75rem"><?= e($cl['student_id'] ?? '—') ?></div>
                  </div>
                  <div style="background:#0d1117;border:1px solid #30363d;border-radius:6px;padding:12px;margin-bottom:12px">
                    <div style="font-size:0.75rem;color:#484f58;text-transform:uppercase;margin-bottom:4px">Proof</div>
                    <div style="font-size:0.85rem"><?= nl2br(e($cl['proof_description'])) ?></div>
                    <?php if ($cl['proof_image']): ?>
                      <img src="<?= APP_URL ?>/uploads/claims/<?= e($cl['proof_image']) ?>" class="img-fluid mt-2" style="max-height:160px;border-radius:4px;border:1px solid #30363d">
                    <?php endif; ?>
                  </div>
                  <form method="POST" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="claim_id" value="<?= $cl['id'] ?>">
                    <label class="form-label" style="font-size:0.75rem;color:#8b949e">Admin Note</label>
                    <textarea name="admin_note" class="form-control form-control-sm mb-2" style="background:#0d1117;border-color:#30363d;color:#c9d1d9;font-size:0.85rem" rows="2"></textarea>
                    <div class="d-flex gap-2">
                      <button type="submit" name="action" value="approve" class="btn btn-ops btn-ops-review flex-fill"><i class="ti ti-check me-1"></i>Approve</button>
                      <button type="submit" name="action" value="reject" class="btn btn-ops flex-fill" style="border-color:rgba(248,81,73,0.3);color:#f85149"><i class="ti ti-x me-1"></i>Reject</button>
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

  <!-- Custody / Collection Queue -->
  <div class="panel">
    <div class="panel-header">
      <span><i class="ti ti-lock me-1" style="color:#d29922"></i>Custody Queue <span class="badge badge-ops badge-ops-claimed"><?= count($custody_items) ?></span></span>
    </div>
    <div class="panel-body">
      <?php if (empty($custody_items)): ?>
        <div class="ops-empty">
          <i class="ti ti-package"></i>
          <p>No items in custody</p>
        </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table ops-table">
          <thead><tr><th>Item</th><th>Location</th><th>Since</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($custody_items as $item): ?>
          <tr>
            <td><a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>"><?= e($item['title']) ?></a></td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= e($item['loc_name']) ?></span></td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= time_ago($item['updated_at']) ?></span></td>
            <td>
              <form method="POST" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                <button type="submit" name="action" value="resolve" class="btn btn-ops btn-ops-sm btn-ops-resolve" data-confirm="Mark as resolved?">Resolve</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ── Incoming Reports ─────────────────────────── -->
<div class="ops-grid">
  <div class="panel">
    <div class="panel-header">
      <span><i class="ti ti-alert-triangle me-1 color-danger"></i>Lost Reports <span class="badge badge-ops badge-ops-lost"><?= count($recent_lost) ?></span></span>
      <a href="<?= APP_URL ?>/pages/browse.php?type=lost" class="btn btn-ops btn-ops-sm">All</a>
    </div>
    <div class="panel-body">
      <div class="table-responsive">
        <table class="table ops-table">
          <thead><tr><th>Title</th><th>Location</th><th>Reporter</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recent_lost as $item): ?>
          <tr>
            <td><a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>"><?= e($item['title']) ?></a></td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= e($item['loc_name']) ?></span></td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= e($item['reporter']) ?></span></td>
            <td><span class="badge-ops badge-ops-<?= $item['status'] ?>"><?= $item['status'] ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($recent_lost)): ?>
            <tr><td colspan="4" class="ops-empty"><p>None</p></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header">
      <span><i class="ti ti-circle-check me-1 color-success"></i>Found Reports <span class="badge badge-ops badge-ops-found"><?= count($recent_found) ?></span></span>
      <a href="<?= APP_URL ?>/pages/browse.php?type=found" class="btn btn-ops btn-ops-sm">All</a>
    </div>
    <div class="panel-body">
      <div class="table-responsive">
        <table class="table ops-table">
          <thead><tr><th>Title</th><th>Location</th><th>Reporter</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recent_found as $item): ?>
          <tr>
            <td><a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>"><?= e($item['title']) ?></a></td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= e($item['loc_name']) ?></span></td>
            <td><span class="text-muted" style="font-size:0.75rem"><?= e($item['reporter']) ?></span></td>
            <td><span class="badge-ops badge-ops-<?= $item['status'] ?>"><?= $item['status'] ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($recent_found)): ?>
            <tr><td colspan="4" class="ops-empty"><p>None</p></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ── Analytics ────────────────────────────────── -->
<div class="ops-grid" style="grid-template-columns: 2fr 1fr">
  <div class="panel">
    <div class="panel-header"><span><i class="ti ti-chart-bar me-1"></i>Reports / Month</span></div>
    <div class="panel-body has-padding">
      <div class="chart-box"><canvas id="chartMonthly"></canvas></div>
    </div>
  </div>
  <div class="panel">
    <div class="panel-header"><span><i class="ti ti-chart-pie me-1"></i>By Category</span></div>
    <div class="panel-body has-padding">
      <div class="chart-box"><canvas id="chartCategories"></canvas></div>
    </div>
  </div>
</div>

<div class="ops-grid" style="grid-template-columns: 1fr 1fr">
  <div class="panel">
    <div class="panel-header"><span><i class="ti ti-chart-bar me-1"></i>Lost vs Found</span></div>
    <div class="panel-body has-padding">
      <div class="chart-box"><canvas id="chartType"></canvas></div>
    </div>
  </div>
  <div class="panel">
    <div class="panel-header"><span><i class="ti ti-chart-pie me-1"></i>Status Distribution</span></div>
    <div class="panel-body has-padding">
      <div class="chart-box"><canvas id="chartStatus"></canvas></div>
    </div>
  </div>
</div>

<!-- ── Activity Feed ────────────────────────────── -->
<div class="panel">
  <div class="panel-header">
    <span><i class="ti ti-activity me-1 color-info"></i>System Activity</span>
  </div>
  <div class="panel-body">
    <div class="ops-feed">
      <?php foreach ($activity as $act): ?>
      <?php
        $ind = in_array($act['status'], ['resolved','claimed']) ? 'feed-indicator-resolved' : ($act['type'] === 'found' ? 'feed-indicator-found' : 'feed-indicator-lost');
        $label = in_array($act['status'], ['resolved','claimed']) ? 'resolved' : $act['type'];
      ?>
      <div class="ops-feed-item">
        <div class="feed-indicator <?= $ind ?>"></div>
        <div class="feed-content">
          <strong><?= e($act['title']) ?></strong>
          <span class="text-muted"> &mdash; <?= $label ?> &middot; <?= e($act['loc_name']) ?></span>
        </div>
        <div class="feed-time"><?= time_ago($act['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($activity)): ?>
        <div class="ops-empty">
          <i class="ti ti-history"></i>
          <p>No activity recorded</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ── Chart.js ─────────────────────────────────── -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const chartDefaults = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: '#21262d' }, ticks: { color: '#484f58', font: { size: 11 } } },
      y: { grid: { color: '#21262d' }, ticks: { color: '#484f58', font: { size: 11 }, stepSize: 1 }, beginAtZero: true }
    }
  };

  // Monthly trend
  new Chart(document.getElementById('chartMonthly'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($chart_monthly, 'month') ?: ['—']) ?>,
      datasets: [{
        data: <?= json_encode(array_column($chart_monthly, 'count') ?: [0]) ?>,
        backgroundColor: 'rgba(56,139,253,0.6)',
        borderColor: '#388bfd',
        borderWidth: 1,
        borderRadius: 4,
      }]
    },
    options: chartDefaults
  });

  // Category doughnut
  new Chart(document.getElementById('chartCategories'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($chart_categories, 'name') ?: ['—']) ?>,
      datasets: [{
        data: <?= json_encode(array_column($chart_categories, 'count') ?: [0]) ?>,
        backgroundColor: ['#388bfd','#3fb950','#f85149','#d29922','#bc8cff','#79c0ff','#ffa657','#7ee787'],
        borderWidth: 0,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'right', labels: { color: '#8b949e', padding: 8, font: { size: 11 } } } }
    }
  });

  // Type bar
  const typeLabels = <?= json_encode(array_column($chart_type, 'type')) ?>;
  new Chart(document.getElementById('chartType'), {
    type: 'bar',
    data: {
      labels: typeLabels.length ? typeLabels.map(t => t.charAt(0).toUpperCase()+t.slice(1)) : ['—'],
      datasets: [{
        data: <?= json_encode(array_column($chart_type, 'count') ?: [0]) ?>,
        backgroundColor: typeLabels.includes('lost') ? 'rgba(248,81,73,0.6)' : 'rgba(56,139,253,0.6)',
        borderColor: typeLabels.includes('lost') ? '#f85149' : '#388bfd',
        borderWidth: 1,
        borderRadius: 4,
      }]
    },
    options: chartDefaults
  });

  // Status pie
  const statusMap = { open:'#8b949e', claimed:'#d29922', resolved:'#3fb950', archived:'#484f58' };
  const statusLabels = <?= json_encode(array_column($chart_status, 'status')) ?>;
  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: statusLabels.length ? statusLabels.map(s => s.charAt(0).toUpperCase()+s.slice(1)) : ['—'],
      datasets: [{
        data: <?= json_encode(array_column($chart_status, 'count') ?: [0]) ?>,
        backgroundColor: statusLabels.length ? statusLabels.map(s => statusMap[s]||'#484f58') : ['#484f58'],
        borderWidth: 0,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'right', labels: { color: '#8b949e', padding: 8, font: { size: 11 } } } }
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
