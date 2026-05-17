<?php
// ============================================================
// pages/edit_report.php — Edit or delete own item report
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
$pdo     = db();
$uid     = (int)$_SESSION['user_id'];
$item_id = (int)($_GET['id'] ?? 0);
$user    = current_user();

$item = $pdo->prepare("SELECT * FROM items WHERE id=?");
$item->execute([$item_id]);
$item = $item->fetch();
if (!$item) { http_response_code(404); die("Item not found."); }
if ($item['user_id'] !== $uid && $user['role'] !== 'admin') {
    http_response_code(403); die("Access denied.");
}

$categories = get_categories();
$locations  = get_locations();
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    // DELETE
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        try {
            if ($item['image_path'] && file_exists(UPLOAD_ITEMS . $item['image_path'])) {
                unlink(UPLOAD_ITEMS . $item['image_path']);
            }
            $pdo->prepare("DELETE FROM items WHERE id=?")->execute([$item_id]);
            set_flash('success', 'Report deleted successfully.');
        } catch (\PDOException $e) {
            log_exception($e);
            set_flash('error', 'Something went wrong. Please try again.');
        }
        header("Location: " . APP_URL . "/pages/my_reports.php"); exit;
    }

    // UPDATE
    $type   = in_array($_POST['type'] ?? '', ['lost','found']) ? $_POST['type'] : $item['type'];
    $cat    = (int)($_POST['category_id']  ?? $item['category_id']);
    $loc    = (int)($_POST['location_id']  ?? $item['location_id']);
    $title  = sanitize($_POST['title']      ?? '');
    $desc   = sanitize($_POST['description']?? '');
    $date   = sanitize($_POST['date_occurred'] ?? '');

    if (strlen($title)<3)  $errors['title'] = "Title too short.";
    if (strlen($desc)<10)  $errors['description'] = "Description too short.";
    if (!$date)            $errors['date_occurred'] = "Date required.";

    $new_img = $item['image_path'];
    if (!empty($_FILES['image']['name'])) {
        $uploaded = upload_image($_FILES['image'], UPLOAD_ITEMS);
        if (!$uploaded) { $errors['image'] = "Image must be JPG, PNG, or WEBP under 5 MB."; }
        else {
            // Remove old image
            if ($item['image_path'] && file_exists(UPLOAD_ITEMS . $item['image_path'])) {
                unlink(UPLOAD_ITEMS . $item['image_path']);
            }
            $new_img = $uploaded;
        }
    }

    if (empty($errors)) {
        try {
            $pdo->prepare("UPDATE items SET type=?,category_id=?,location_id=?,title=?,description=?,date_occurred=?,image_path=? WHERE id=?")
                ->execute([$type,$cat,$loc,$title,$desc,$date,$new_img,$item_id]);
            set_flash('success','Report updated successfully.');
            header("Location: " . APP_URL . "/pages/item_detail.php?id=$item_id"); exit;
        } catch (\PDOException $e) {
            log_exception($e);
            $errors['_general'] = 'Something went wrong while saving changes. Please try again.';
        }
    }
    // Re-populate from POST on error
    $item = array_merge($item, compact('type','cat','loc','title','desc','date'));
}

$page_title = 'Edit Report';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card shadow">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="ti ti-edit me-1"></i>Edit Report</h5>
        <!-- Delete button -->
        <form method="POST" class="d-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <button class="btn btn-sm btn-outline-danger"
            data-confirm="Permanently delete this report? This cannot be undone.">
            <i class="ti ti-trash me-1"></i>Delete
          </button>
        </form>
      </div>
      <div class="card-body p-4">
        <?php foreach (['_general'] as $gk): if (!empty($errors[$gk])): ?><div class="alert alert-danger"><?= e($errors[$gk]) ?></div><?php endif; endforeach; ?><?php foreach ($errors as $field => $err): if (in_array($field, ['_general','title','description','date_occurred','image'], true)) continue; ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Type</label>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="type" value="lost" id="editTypeLost"
                  <?= $item['type']==='lost'?'checked':'' ?> required>
                <label class="form-check-label text-danger fw-bold" for="editTypeLost">Lost</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="type" value="found" id="editTypeFound"
                  <?= $item['type']==='found'?'checked':'' ?> required>
                <label class="form-check-label text-success fw-bold" for="editTypeFound">Found</label>
              </div>
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="editCategory" class="form-label">Category</label>
              <select name="category_id" id="editCategory" class="form-select" required>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= $item['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Please select a category.</div>
            </div>
            <div class="col-md-6">
              <label for="editLocation" class="form-label">Location</label>
              <select name="location_id" id="editLocation" class="form-select" required>
                <?php foreach ($locations as $l): ?>
                  <option value="<?= $l['id'] ?>" <?= $item['location_id']==$l['id']?'selected':'' ?>><?= e($l['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Please select a location.</div>
            </div>
          </div>
          <div class="mb-3">
            <label for="editTitle" class="form-label">Title</label>
            <input type="text" name="title" id="editTitle" class="form-control <?= field_error('title', $errors) ?>" value="<?= e($item['title']) ?>" required>
            <div class="invalid-feedback"><?= field_error_text('title', $errors) ?: 'Title is required (min 3 characters).' ?></div>
          </div>
          <div class="mb-3">
            <label for="editDesc" class="form-label">Description</label>
            <textarea name="description" id="editDesc" class="form-control <?= field_error('description', $errors) ?>" rows="4" required minlength="10"><?= e($item['description']) ?></textarea>
            <div class="invalid-feedback"><?= field_error_text('description', $errors) ?: 'Description is required (min 10 characters).' ?></div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="editDate" class="form-label">Date</label>
              <input type="date" name="date_occurred" id="editDate" class="form-control <?= field_error('date_occurred', $errors) ?>"
                value="<?= e($item['date_occurred']) ?>" max="<?= date('Y-m-d') ?>" required>
              <div class="invalid-feedback"><?= field_error_text('date_occurred', $errors) ?: 'Please select a date.' ?></div>
            </div>
            <div class="col-md-6">
              <label for="editImage" class="form-label">Replace Photo <span class="text-muted small">(optional)</span></label>
              <input type="file" name="image" id="editImage" class="form-control <?= field_error('image', $errors) ?>" accept="image/jpeg,image/png,image/webp">
              <div class="invalid-feedback"><?= field_error_text('image', $errors) ?></div>
              <?php if ($item['image_path']): ?>
                <small class="text-muted">Current: <a href="<?= APP_URL ?>/uploads/items/<?= e($item['image_path']) ?>" target="_blank">view</a></small>
              <?php endif; ?>
            </div>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i>Save Changes</button>
            <a href="<?= APP_URL ?>/pages/item_detail.php?id=<?= $item_id ?>" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
