<?php
// ============================================================
// pages/report.php — Report a lost or found item
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$pdo        = db();
$submitter  = current_user();
$categories = get_categories();
$locations  = get_locations();
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $errors['_general'] = "Invalid request."; }
    else {
        $type     = in_array($_POST['type'] ?? '', ['lost','found']) ? $_POST['type'] : '';
        $cat      = (int)($_POST['category_id']  ?? 0);
        $loc      = (int)($_POST['location_id']  ?? 0);
        $title    = sanitize($_POST['title']      ?? '');
        $desc     = sanitize($_POST['description']?? '');
        $date     = sanitize($_POST['date_occurred'] ?? '');
        $img_path = null;

        if (!$type)          $errors['type'] = "Select lost or found.";
        if (!$cat)           $errors['category_id'] = "Select a category.";
        if (!$loc)           $errors['location_id'] = "Select a location.";
        if (strlen($title)<3)$errors['title'] = "Title is required (min 3 chars).";
        if (strlen($desc)<10)$errors['description'] = "Description is required (min 10 chars).";
        if (!$date)          $errors['date_occurred'] = "Date is required.";

        // Image upload (optional)
        if (!empty($_FILES['image']['name'])) {
            $img_path = upload_image($_FILES['image'], UPLOAD_ITEMS);
            if (!$img_path) $errors['image'] = "Image must be JPG, PNG, or WEBP under 5 MB.";
        }

        if (empty($errors)) {
            try {
                $uid = $_SESSION['user_id'];
                $pdo->prepare("
                    INSERT INTO items (user_id,type,category_id,location_id,title,description,date_occurred,image_path)
                    VALUES (?,?,?,?,?,?,?,?)
                ")->execute([$uid, $type, $cat, $loc, $title, $desc, $date, $img_path]);

                $item_id = (int)$pdo->lastInsertId();

                // ── Auto match check ─────────────────────────────
                run_match_check($item_id, $type, $title, $desc, $pdo, $submitter);
            } catch (\PDOException $e) {
                log_exception($e);
                $errors['_general'] = "Something went wrong while saving your report. Please try again.";
            }

            if (empty($errors)) {
                set_flash('success', 'Item reported successfully! You will be notified if a match is found.');
                header("Location: " . APP_URL . "/pages/my_reports.php"); exit;
            }
        }
    }
}

// ─── Auto match helper ─────────────────────────────────
function run_match_check(int $new_id, string $type, string $title, string $desc, PDO $pdo, array $submitter): void {
    $opposite = $type === 'lost' ? 'found' : 'lost';
    $new_keywords = extract_keywords("$title $desc");
    if (empty($new_keywords)) return;

    $cat = (int)($_POST['category_id'] ?? 0);
    $loc = (int)($_POST['location_id'] ?? 0);
    $date = sanitize($_POST['date_occurred'] ?? '');

    $like_parts = array_fill(0, count($new_keywords), "(LOWER(CONCAT(i.title,' ',i.description)) LIKE ?)");
    $like_sql   = implode(' OR ', $like_parts);
    $like_vals  = array_map(fn($k) => "%$k%", $new_keywords);

    $sql = "SELECT i.id, i.user_id, i.title, i.description, i.category_id, i.location_id, i.date_occurred, u.email, u.full_name
            FROM items i
            JOIN users u ON u.id=i.user_id
            WHERE i.type=? AND i.status='open'
              AND (
                    i.category_id=?
                 OR i.location_id=?
                 OR $like_sql
              )";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$opposite, $cat, $loc], $like_vals));
    $matches = $stmt->fetchAll();
    if (empty($matches)) return;

    require_once __DIR__ . '/../includes/mailer.php';

    foreach ($matches as $m) {
        $score = 0;
        if ($m['category_id'] === $cat) {
            $score += 3;
        }
        if ($m['location_id'] === $loc) {
            $score += 2;
        }

        $other_keywords = extract_keywords($m['title'] . ' ' . $m['description']);
        $common_keywords = array_values(array_intersect($new_keywords, $other_keywords));
        $common_count = count($common_keywords);
        if ($common_count >= 3) {
            $score += 3;
        } elseif ($common_count === 2) {
            $score += 2;
        } elseif ($common_count === 1) {
            $score += 1;
        }

        $new_date = strtotime($date);
        $other_date = strtotime($m['date_occurred']);
        if ($new_date && $other_date) {
            $days = abs($new_date - $other_date) / 86400;
            if ($days <= 3) {
                $score += 2;
            } elseif ($days <= 7) {
                $score += 1;
            } elseif ($days <= 14) {
                $score += 0.5;
            }
        }

        if ($score < 5.0) {
            continue;
        }

        $lost_id  = $type === 'lost'  ? $new_id : $m['id'];
        $found_id = $type === 'found' ? $new_id : $m['id'];

        $dup = $pdo->prepare("SELECT id FROM match_log WHERE lost_item_id=? AND found_item_id=?");
        $dup->execute([$lost_id, $found_id]);
        if ($dup->fetch()) {
            continue;
        }

        $pdo->prepare("INSERT INTO match_log (lost_item_id, found_item_id) VALUES (?,?)")
            ->execute([$lost_id, $found_id]);

        $lost_title  = $type === 'lost'  ? $title : $m['title'];
        $found_title = $type === 'found' ? $title : $m['title'];

        add_notification($m['user_id'],
            "Possible match found for your $opposite item: {$m['title']}",
            "/pages/item_detail.php?id=$found_id"
        );
        notify_match($m['email'], $m['full_name'], $lost_title, $found_title, $found_id);

        if ($submitter['id'] !== $m['user_id']) {
            add_notification($submitter['id'],
                "Possible match found for your $type item: $title",
                "/pages/item_detail.php?id=$found_id"
            );
            notify_match($submitter['email'], $submitter['full_name'], $lost_title, $found_title, $found_id);
        }
    }
}

function extract_keywords(string $text): array {
    $clean = strtolower(preg_replace('/[^a-z0-9\s]/', ' ', $text));
    $words = array_filter(array_map('trim', explode(' ', $clean)), fn($w) => strlen($w) > 3);
    return array_values(array_unique($words));
}

$page_title = 'Report Item';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card shadow">
      <div class="card-header bg-white">
        <h5 class="mb-0"><i class="ti ti-plus me-1"></i>Report a Lost or Found Item</h5>
      </div>
      <div class="card-body p-4">
        <?php if (!empty($errors['_general'])): ?><div class="alert alert-danger"><?= e($errors['_general']) ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="type" value="lost" id="typeLost"
                  <?= ($_POST['type']??'lost')==='lost'?'checked':'' ?> required>
                <label class="form-check-label text-danger fw-bold" for="typeLost">I Lost an item</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="type" value="found" id="typeFound"
                  <?= ($_POST['type']??'')==='found'?'checked':'' ?> required>
                <label class="form-check-label text-success fw-bold" for="typeFound">I Found an item</label>
              </div>
            </div>
            <div class="invalid-feedback d-block" style="<?= field_error('type', $errors) ? '' : 'display:none' ?>"><?= field_error_text('type', $errors) ?></div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="reportCategory" class="form-label">Category <span class="text-danger">*</span></label>
              <select name="category_id" id="reportCategory" class="form-select <?= field_error('category_id', $errors) ?>" required>
                <option value="">Select category…</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= (($_POST['category_id']??0)==$c['id'])?'selected':'' ?>>
                    <?= e($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback"><?= field_error_text('category_id', $errors) ?: 'Please select a category.' ?></div>
            </div>
            <div class="col-md-6">
              <label for="reportLocation" class="form-label">Campus Location <span class="text-danger">*</span></label>
              <select name="location_id" id="reportLocation" class="form-select <?= field_error('location_id', $errors) ?>" required>
                <option value="">Select location…</option>
                <?php foreach ($locations as $l): ?>
                  <option value="<?= $l['id'] ?>" <?= (($_POST['location_id']??0)==$l['id'])?'selected':'' ?>>
                    <?= e($l['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback"><?= field_error_text('location_id', $errors) ?: 'Please select a location.' ?></div>
            </div>
          </div>

          <div class="mb-3">
            <label for="reportTitle" class="form-label">Item Title <span class="text-danger">*</span></label>
            <input type="text" name="title" id="reportTitle" class="form-control <?= field_error('title', $errors) ?>" placeholder="e.g. Black Samsung Galaxy A54"
              value="<?= e($_POST['title'] ?? '') ?>" required>
            <div class="invalid-feedback"><?= field_error_text('title', $errors) ?: 'Title is required (min 3 characters).' ?></div>
          </div>

          <div class="mb-3">
            <label for="reportDesc" class="form-label">Description <span class="text-danger">*</span></label>
            <textarea name="description" id="reportDesc" class="form-control <?= field_error('description', $errors) ?>" rows="4"
              placeholder="Describe the item in detail — color, brand, markings, contents, etc." required minlength="10"><?= e($_POST['description'] ?? '') ?></textarea>
            <div class="invalid-feedback"><?= field_error_text('description', $errors) ?: 'Description is required (min 10 characters).' ?></div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="reportDate" class="form-label">Date Lost/Found <span class="text-danger">*</span></label>
              <input type="date" name="date_occurred" id="reportDate" class="form-control <?= field_error('date_occurred', $errors) ?>"
                max="<?= date('Y-m-d') ?>" value="<?= e($_POST['date_occurred'] ?? date('Y-m-d')) ?>" required>
              <div class="invalid-feedback"><?= field_error_text('date_occurred', $errors) ?: 'Please select a date.' ?></div>
            </div>
            <div class="col-md-6">
              <label for="imageInput" class="form-label">Photo <span class="text-muted small">(optional, max 5 MB)</span></label>
              <input type="file" name="image" id="imageInput" class="form-control <?= field_error('image', $errors) ?>" accept="image/jpeg,image/png,image/webp">
              <div class="invalid-feedback"><?= field_error_text('image', $errors) ?></div>
            </div>
          </div>

          <!-- Image preview -->
          <div id="preview-wrap" class="mb-3 d-none">
            <img id="preview-img" src="" class="img-thumbnail" style="max-height:180px" alt="Image preview">
          </div>

          <button type="submit" class="btn btn-primary px-4"><i class="ti ti-send me-1"></i>Submit Report</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
