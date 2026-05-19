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
$recent_found = $pdo->query("
    SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, l.name AS loc_name
    FROM items i
    JOIN categories c ON c.id = i.category_id
    JOIN locations  l ON l.id = i.location_id
    WHERE i.type='found' AND i.status='open'
    ORDER BY i.created_at DESC LIMIT 6
")->fetchAll();

// Latest 6 lost items
$recent_lost = $pdo->query("
    SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, l.name AS loc_name
    FROM items i
    JOIN categories c ON c.id = i.category_id
    JOIN locations  l ON l.id = i.location_id
    WHERE i.type='lost' AND i.status='open'
    ORDER BY i.created_at DESC LIMIT 6
")->fetchAll();

// Recent activity feed
$activity = $pdo->query("
    (SELECT i.id, i.title, i.type, i.status, i.date_occurred, i.created_at, l.name AS loc_name,
            'report' AS activity_type
     FROM items i
     JOIN locations l ON l.id = i.location_id
     ORDER BY i.created_at DESC LIMIT 8)
")->fetchAll();

require_once __DIR__ . '/includes/header.php';

// Load categories and locations for search filters
$categories = get_categories();
$locations  = get_locations();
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
    <div class="card card-stat border-danger py-3">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon-circle bg-danger-subtle me-3">
          <i class="ti ti-alert-circle text-danger"></i>
        </div>
        <div>
          <div class="display-5 fw-bold text-danger"><?= (int)$stats['lost_open'] ?></div>
          <div class="text-muted small">Open Lost Reports</div>
          <div class="text-muted smaller">Active reports needing attention</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-stat border-success py-3">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon-circle bg-success-subtle me-3">
          <i class="ti ti-circle-check text-success"></i>
        </div>
        <div>
          <div class="display-5 fw-bold text-success"><?= (int)$stats['found_open'] ?></div>
          <div class="text-muted small">Open Found Reports</div>
          <div class="text-muted smaller">Items waiting to be claimed</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-stat border-primary py-3">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon-circle bg-primary-subtle me-3">
          <i class="ti ti-rosette text-primary"></i>
        </div>
        <div>
          <div class="display-5 fw-bold text-primary"><?= (int)$stats['resolved'] ?></div>
          <div class="text-muted small">Items Reunited</div>
          <div class="text-muted smaller">Successfully returned to owners</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Search bar -->
<div class="card shadow-sm search-card mb-4">
  <div class="card-body p-4">
    <form action="<?= APP_URL ?>/pages/browse.php" method="GET" class="search-form" novalidate>
      <div class="search-row-main g-3">
        <div class="search-input-group col-12">
          <i class="ti ti-search search-icon-inside"></i>
          <input type="text" name="q" class="form-control search-input-lg" placeholder="Search by keyword e.g. black phone, Samsung, ID card…">
        </div>
      </div>
      <div class="search-row-filters g-3 mt-2">
        <div class="col-md-3 col-sm-6">
          <label class="form-label form-label-sm text-muted">Type</label>
          <select name="type" class="form-select form-select-lg">
            <option value="">All Types</option>
            <option value="lost">Lost</option>
            <option value="found">Found</option>
          </select>
        </div>
        <div class="col-md-3 col-sm-6">
          <label class="form-label form-label-sm text-muted">Category</label>
          <select name="cat" class="form-select form-select-lg">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 col-sm-6">
          <label class="form-label form-label-sm text-muted">Location</label>
          <select name="loc" class="form-select form-select-lg">
            <option value="">All Locations</option>
            <?php foreach ($locations as $loc): ?>
            <option value="<?= $loc['id'] ?>"><?= e($loc['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <button type="submit" class="btn btn-primary btn-search-lg w-100"><i class="ti ti-search me-1"></i>Search</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Recent found items -->
<section class="mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="ti ti-circle-check text-success me-2"></i>Recently Found Items</h5>
    <a href="<?= APP_URL ?>/pages/browse.php?type=found" class="btn btn-sm btn-outline-primary">View All <i class="ti ti-arrow-right ms-1"></i></a>
  </div>
  <div class="row g-3">
    <?php foreach ($recent_found as $item): ?>
    <div class="col-md-4 col-sm-6">
      <div class="card h-100 item-card shadow-sm">
        <div class="item-card-image">
          <?php if ($item['image_path']): ?>
            <img src="<?= APP_URL ?>/uploads/items/<?= e($item['image_path']) ?>" alt="<?= e($item['title']) ?>">
          <?php else: ?>
            <div class="item-card-placeholder">
              <i class="<?= e($item['cat_icon']) ?>"></i>
            </div>
          <?php endif; ?>
          <span class="item-card-badge badge bg-success">Found</span>
        </div>
        <div class="card-body">
          <h6 class="item-card-title"><?= e($item['title']) ?></h6>
          <p class="item-card-location text-muted small mb-1"><i class="ti ti-map-pin me-1"></i><?= e($item['loc_name']) ?></p>
          <p class="item-card-time text-muted smaller mb-0"><i class="ti ti-clock me-1"></i><?= time_ago($item['created_at']) ?></p>
        </div>
        <div class="card-footer bg-transparent border-top-0">
          <a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary w-100">View Details</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($recent_found)): ?>
    <div class="col-12">
      <div class="empty-state text-center py-4">
        <div class="empty-state-icon mb-3"><i class="ti ti-package"></i></div>
        <h5 class="text-muted">No found items yet</h5>
        <p class="text-muted mb-3">Be the first to help someone recover their belongings.</p>
        <?php if (is_logged_in()): ?>
        <a href="<?= APP_URL ?>/pages/report.php?type=found" class="btn btn-primary"><i class="ti ti-plus me-1"></i>Report Found Item</a>
        <?php else: ?>
        <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary"><i class="ti ti-user-plus me-1"></i>Register to Report</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- Recent lost items -->
<section class="mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="ti ti-alert-circle text-danger me-2"></i>Recently Lost Items</h5>
    <a href="<?= APP_URL ?>/pages/browse.php?type=lost" class="btn btn-sm btn-outline-danger">View All <i class="ti ti-arrow-right ms-1"></i></a>
  </div>
  <div class="row g-3">
    <?php foreach ($recent_lost as $item): ?>
    <div class="col-md-4 col-sm-6">
      <div class="card h-100 item-card shadow-sm">
        <div class="item-card-image">
          <?php if ($item['image_path']): ?>
            <img src="<?= APP_URL ?>/uploads/items/<?= e($item['image_path']) ?>" alt="<?= e($item['title']) ?>">
          <?php else: ?>
            <div class="item-card-placeholder">
              <i class="<?= e($item['cat_icon']) ?>"></i>
            </div>
          <?php endif; ?>
          <span class="item-card-badge badge bg-danger">Lost</span>
        </div>
        <div class="card-body">
          <h6 class="item-card-title"><?= e($item['title']) ?></h6>
          <p class="item-card-location text-muted small mb-1"><i class="ti ti-map-pin me-1"></i><?= e($item['loc_name']) ?></p>
          <p class="item-card-time text-muted smaller mb-0"><i class="ti ti-clock me-1"></i><?= time_ago($item['created_at']) ?></p>
        </div>
        <div class="card-footer bg-transparent border-top-0">
          <a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger w-100">View Details</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($recent_lost)): ?>
    <div class="col-12">
      <div class="empty-state text-center py-4">
        <div class="empty-state-icon mb-3"><i class="ti ti-search"></i></div>
        <h5 class="text-muted">No lost items reported yet</h5>
        <p class="text-muted mb-3">Lost something? Report it here and we'll help you find it.</p>
        <?php if (is_logged_in()): ?>
        <a href="<?= APP_URL ?>/pages/report.php?type=lost" class="btn btn-danger"><i class="ti ti-plus me-1"></i>Report Lost Item</a>
        <?php else: ?>
        <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-danger"><i class="ti ti-user-plus me-1"></i>Register to Report</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- How It Works -->
<section class="mb-4">
  <div class="card how-it-works-card shadow-sm">
    <div class="card-body p-4">
      <h5 class="mb-4 text-center"><i class="ti ti-info-circle me-2"></i>How It Works</h5>
      <div class="row g-4">
        <div class="col-md-4 text-center">
          <div class="how-it-works-step mx-auto mb-3">1</div>
          <h6 class="fw-bold">Report an Item</h6>
          <p class="text-muted small mb-0">Lost or found something? Create a report with details and a photo.</p>
        </div>
        <div class="col-md-4 text-center">
          <div class="how-it-works-step mx-auto mb-3">2</div>
          <h6 class="fw-bold">Get Matched</h6>
          <p class="text-muted small mb-0">Our system automatically matches lost items with found reports.</p>
        </div>
        <div class="col-md-4 text-center">
          <div class="how-it-works-step mx-auto mb-3">3</div>
          <h6 class="fw-bold">Reclaim Your Item</h6>
          <p class="text-muted small mb-0">Connect with the finder securely and get your belongings back.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Recent Activity Feed -->
<section class="mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="ti ti-activity me-2"></i>Recent Activity</h5>
  </div>
  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="activity-feed">
        <?php foreach ($activity as $act): ?>
        <?php
          $is_found = $act['type'] === 'found';
          $is_resolved = $act['status'] === 'resolved' || $act['status'] === 'claimed';
          $icon = $is_resolved ? 'ti ti-circle-check text-success' : ($is_found ? 'ti ti-hand-rock text-success' : 'ti ti-alert-triangle text-danger');
          $label = $is_resolved ? 'Reunited' : ($is_found ? 'Found' : 'Lost');
          $badge_color = $is_resolved ? 'bg-success' : ($is_found ? 'bg-success' : 'bg-danger');
        ?>
        <div class="activity-item">
          <div class="activity-icon"><i class="<?= $icon ?>"></i></div>
          <div class="activity-content">
            <span class="activity-badge badge <?= $badge_color ?> me-1"><?= $label ?></span>
            <strong><?= e($act['title']) ?></strong>
            <span class="text-muted small">near <?= e($act['loc_name']) ?></span>
          </div>
          <div class="activity-time text-muted smaller">
            <i class="ti ti-clock me-1"></i><?= time_ago($act['created_at']) ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($activity)): ?>
        <div class="text-center py-4">
          <div class="empty-state-icon mb-3"><i class="ti ti-history"></i></div>
          <h5 class="text-muted">No activity yet</h5>
          <p class="text-muted mb-0">Be the first to report an item and get things started!</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
