<?php
// ============================================================
// pages/item_detail.php — Item detail + claim submission
// ============================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo     = db();
$item_id = (int)($_GET['id'] ?? 0);

$item = $pdo->prepare("
    SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, l.name AS loc_name,
           u.full_name AS reporter, u.email AS reporter_email, u.id AS reporter_id
    FROM items i
    JOIN categories c ON c.id = i.category_id
    JOIN locations  l ON l.id = i.location_id
    JOIN users      u ON u.id = i.user_id
    WHERE i.id = ?
");
$item->execute([$item_id]);
$item = $item->fetch();
if (!$item) { http_response_code(404); die("Item not found."); }

$user   = current_user();
$errors = [];
$claim_submitted = false;

// Handle claim submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_claim'])) {
    require_login();
    if (!verify_csrf()) { $errors['_general'] = "Invalid request."; }
    elseif ($item['type'] !== 'found') { $errors['_general'] = "Claims can only be submitted on found items."; }
    elseif ($item['status'] !== 'open') { $errors['_general'] = "This item is no longer available."; }
    elseif ($item['reporter_id'] === (int)$_SESSION['user_id']) { $errors['_general'] = "You cannot claim your own report."; }
    else {
        // Check duplicate claim
        $dup = $pdo->prepare("SELECT id FROM claims WHERE item_id=? AND claimant_id=? AND status='pending'");
        $dup->execute([$item_id, $_SESSION['user_id']]);
        if ($dup->fetch()) { $errors['_general'] = "You already have a pending claim on this item."; }
        else {
            $proof      = sanitize($_POST['proof_description'] ?? '');
            $proof_img  = null;
            if (strlen($proof) < 20) { $errors['proof_description'] = "Please provide a more detailed proof description (min 20 characters)."; }

            if (!empty($_FILES['proof_image']['name'])) {
                $proof_img = upload_image($_FILES['proof_image'], UPLOAD_CLAIMS);
                if (!$proof_img) $errors['proof_image'] = "Proof image must be JPG, PNG, or WEBP under 5 MB.";
            }

            if (empty($errors)) {
                try {
                    $pdo->prepare("INSERT INTO claims (item_id, claimant_id, proof_description, proof_image) VALUES (?,?,?,?)")
                        ->execute([$item_id, $_SESSION['user_id'], $proof, $proof_img]);

                    $claim_id = (int)$pdo->lastInsertId();

                    // Notify finder (reporter of found item)
                    add_notification($item['reporter_id'],
                        "A claim has been submitted on your found item: " . $item['title'],
                        "/pages/item_detail.php?id=$item_id"
                    );
                    require_once __DIR__ . '/../includes/mailer.php';
                    notify_claim_received($item['reporter_email'], $item['reporter'], $item['title'], $claim_id);

                    $claim_submitted = true;
                    set_flash('success', 'Your claim has been submitted. The administrator will review it shortly.');
                    header("Location: " . APP_URL . "/pages/my_reports.php"); exit;
                } catch (\PDOException $e) {
                    log_exception($e);
                    $errors['_general'] = "Something went wrong while submitting your claim. Please try again.";
                }
            }
        }
    }
}

$page_title = e($item['title']);
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row">
  <div class="col-md-8">
    <div class="card shadow-sm mb-3">
      <?php if ($item['image_path']): ?>
        <img src="<?= APP_URL ?>/uploads/items/<?= e($item['image_path']) ?>" class="card-img-top" style="max-height:320px;object-fit:contain;background:#f8f9fa" alt="">
      <?php endif; ?>
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <h4><?= e($item['title']) ?></h4>
          <span class="badge fs-6 bg-<?= item_type_color($item['type']) ?>"><?= ucfirst($item['type']) ?></span>
        </div>
        <hr>
        <dl class="row mb-0">
          <dt class="col-sm-3">Category</dt>
          <dd class="col-sm-9"><i class="<?= e($item['cat_icon']) ?> me-1"></i><?= e($item['cat_name']) ?></dd>
          <dt class="col-sm-3">Location</dt>
          <dd class="col-sm-9"><i class="ti ti-map-pin me-1"></i><?= e($item['loc_name']) ?></dd>
          <dt class="col-sm-3">Date</dt>
          <dd class="col-sm-9"><?= fmt_date($item['date_occurred']) ?></dd>
          <dt class="col-sm-3">Reported by</dt>
          <dd class="col-sm-9"><?= e($item['reporter']) ?></dd>
          <dt class="col-sm-3">Description</dt>
          <dd class="col-sm-9"><?= nl2br(e($item['description'])) ?></dd>
        </dl>
      </div>
    </div>
    <a href="<?= APP_URL ?>/pages/browse.php" class="btn btn-outline-secondary btn-sm"><i class="ti ti-arrow-left me-1"></i>Back to Browse</a>
  </div>

  <!-- Claim panel -->
  <div class="col-md-4">
    <?php if ($item['type'] === 'found' && $item['status'] === 'open'): ?>
      <?php if (!$user): ?>
        <div class="card border-primary">
          <div class="card-body text-center">
            <p>Is this your item?</p>
            <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-primary w-100">Login to Submit a Claim</a>
          </div>
        </div>
      <?php elseif ($item['reporter_id'] !== $user['id']): ?>
        <div class="card border-primary shadow-sm">
          <div class="card-header bg-primary text-white"><i class="ti ti-file-check me-1"></i>Submit a Claim</div>
          <div class="card-body">
            <?php if (!empty($errors['_general'])): ?><div class="alert alert-danger small"><?= e($errors['_general']) ?></div><?php endif; ?>
            <p class="small text-muted">Prove this item belongs to you. Your claim will be reviewed by the administrator.</p>
            <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
              <?= csrf_field() ?>
              <div class="mb-3">
                <label for="claimProof" class="form-label small">Proof of Ownership <span class="text-danger">*</span></label>
                <textarea name="proof_description" id="claimProof" class="form-control form-control-sm <?= field_error('proof_description', $errors) ?>" rows="4"
                  placeholder="Describe the item in detail only the owner would know — contents, serial number, markings, purchase history…" required minlength="20"></textarea>
                <div class="invalid-feedback"><?= field_error_text('proof_description', $errors) ?: 'Please provide a detailed proof description (min 20 characters).' ?></div>
              </div>
              <div class="mb-3">
                <label for="claimImage" class="form-label small">Supporting Photo <span class="text-muted">(optional)</span></label>
                <input type="file" name="proof_image" id="claimImage" class="form-control form-control-sm <?= field_error('proof_image', $errors) ?>" accept="image/jpeg,image/png,image/webp">
                <div class="invalid-feedback"><?= field_error_text('proof_image', $errors) ?></div>
              </div>
              <button type="submit" name="submit_claim" class="btn btn-primary w-100 btn-sm">Submit Claim</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-info">This is your report.</div>
      <?php endif; ?>
    <?php elseif ($item['status'] !== 'open'): ?>
      <div class="alert alert-warning">This item has been <?= e($item['status']) ?>.</div>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
