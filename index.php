<?php
// ============================================================
// index.php — Homepage
// ============================================================
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Home';

// Stats for banner
$pdo   = db();
$stats = get_item_stats();

// Latest 6 found items
$recent = $pdo->query("
    SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, l.name AS loc_name
    FROM items i
    JOIN categories c ON c.id = i.category_id
    JOIN locations  l ON l.id = i.location_id
    WHERE i.type='found' AND i.status='open'
    ORDER BY i.created_at DESC LIMIT 6
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<div class="p-5 mb-4 hero-section text-white rounded-3 shadow">
  <div class="row align-items-center">
    <div class="col-md-8">
      <h1 class="display-6 fw-bold"><i class="ti ti-search me-2"></i>ARU Lost &amp; Found</h1>
      <p class="lead">Lost something on campus? Found something that isn't yours? Report it here and get notified when a match is found.</p>
      <a href="<?= APP_URL ?>/pages/browse.php"  class="btn btn-light me-2"><i class="ti ti-list me-1"></i>Browse Items</a>
      <?php if (is_logged_in()): ?>
      <a href="<?= APP_URL ?>/pages/report.php" class="btn btn-warning"><i class="ti ti-plus me-1"></i>Report Item</a>
      <?php else: ?>
      <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-warning"><i class="ti ti-user-plus me-1"></i>Get Started</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card card-stat border-danger text-center py-3">
      <i class="ti ti-alert-circle text-danger" style="font-size:28px"></i>
      <div class="display-5 fw-bold text-danger"><?= (int)$stats['lost_open'] ?></div>
      <div class="text-muted">Open Lost Reports</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-stat border-success text-center py-3">
      <i class="ti ti-circle-check text-success" style="font-size:28px"></i>
      <div class="display-5 fw-bold text-success"><?= (int)$stats['found_open'] ?></div>
      <div class="text-muted">Open Found Reports</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-stat border-primary text-center py-3">
      <i class="ti ti-rosette text-primary" style="font-size:28px"></i>
      <div class="display-5 fw-bold text-primary"><?= (int)$stats['total_resolved'] ?></div>
      <div class="text-muted">Items Reunited</div>
    </div>
  </div>
</div>

<!-- Search bar -->
<div class="card shadow-sm mb-4">
  <div class="card-body">
    <form action="<?= APP_URL ?>/pages/browse.php" method="GET" class="row g-2 align-items-end" novalidate>
      <div class="col-md-8">
        <input type="text" name="q" class="form-control form-control-lg" placeholder="Search by keyword e.g. black phone, Samsung, ID card…">
      </div>
      <div class="col-md-2">
        <select name="type" class="form-select form-select-lg">
          <option value="">All Types</option>
          <option value="lost">Lost</option>
          <option value="found">Found</option>
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="ti ti-search me-1"></i>Search</button>
      </div>
    </form>
  </div>
</div>

<!-- Recent found items -->
<h5 class="mb-3">Recently Found Items</h5>
<div class="row g-3">
  <?php foreach ($recent as $item): ?>
  <div class="col-md-4 col-sm-6">
    <div class="card h-100 shadow-sm">
      <?php if ($item['image_path']): ?>
        <img src="<?= APP_URL ?>/uploads/items/<?= e($item['image_path']) ?>" class="card-img-top" style="height:150px;object-fit:cover" alt="">
      <?php else: ?>
        <div class="bg-light d-flex align-items-center justify-content-center" style="height:150px">
          <i class="<?= e($item['cat_icon']) ?>" style="font-size:40px;color:#ccc"></i>
        </div>
      <?php endif; ?>
      <div class="card-body">
        <h6 class="card-title"><?= e($item['title']) ?></h6>
        <p class="text-muted small mb-1"><i class="ti ti-map-pin me-1"></i><?= e($item['loc_name']) ?></p>
        <p class="text-muted small"><i class="ti ti-calendar me-1"></i><?= fmt_date($item['date_occurred']) ?></p>
        <span class="badge bg-success">Found</span>
      </div>
      <div class="card-footer bg-transparent">
        <a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary w-100">View Details</a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($recent)): ?>
    <div class="col"><p class="text-muted">No found items reported yet. <a href="<?= APP_URL ?>/pages/report.php">Be the first to report one!</a></p></div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
