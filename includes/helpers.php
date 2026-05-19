<?php
if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}
// ============================================================
// includes/helpers.php — Utility functions
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

// ─── SANITIZATION ───────────────────────────────────────────
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function sanitize(string $s): string { return trim(strip_tags($s)); }

// ─── FORM VALIDATION HELPERS ──────────────────────────────────
function field_error(string $field, array $errors): string {
    return array_key_exists($field, $errors) ? 'is-invalid' : '';
}

function field_error_text(string $field, array $errors): string {
    return $errors[$field] ?? '';
}

// ─── CSRF ────────────────────────────────────────────────────
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): bool {
    return isset($_POST['csrf_token']) && hash_equals(csrf_token(), $_POST['csrf_token']);
}

// ─── FLASH MESSAGES ─────────────────────────────────────────
function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function flash_html(): string {
    $f = get_flash();
    if (!$f) return '';
    $class = match($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    $icon = match($f['type']) {
        'success' => 'ti ti-circle-check',
        'error'   => 'ti ti-alert-circle',
        'warning' => 'ti ti-alert-triangle',
        default   => 'ti ti-info-circle',
    };
    return "<div class='alert {$class} alert-dismissible fade show d-flex align-items-center gap-2' role='alert'>"
         . "<i class='{$icon} fs-5'></i><span>" . e($f['msg']) . "</span>"
         . "<button type='button' class='btn-close ms-auto' data-bs-dismiss='alert'></button></div>";
}

// ─── ERROR LOGGING ───────────────────────────────────────────
function log_error(string $message): void {
    $dir = dirname(LOG_FILE);
    if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
    $msg = "[" . date('Y-m-d H:i:s') . "] " . $message . PHP_EOL;
    @file_put_contents(LOG_FILE, $msg, FILE_APPEND | LOCK_EX);
}

function log_exception(\Throwable $e): void {
    log_error(get_class($e) . ": " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
}

// ─── FILE UPLOAD ─────────────────────────────────────────────
function upload_image(array $file, string $dest_dir): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        log_error("Upload error code: " . $file['error']);
        return false;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        log_error("Upload size exceeded: " . $file['size'] . " bytes");
        return false;
    }

    // Validate extension
    $orig_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($orig_ext, UPLOAD_ALLOWED_EXTS, true)) {
        log_error("Upload rejected: invalid extension '$orig_ext' from file '{$file['name']}'");
        return false;
    }

    // Validate MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $mime_map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($mime_map[$mime]) || !in_array($mime, UPLOAD_ALLOWED, true)) {
        log_error("Upload rejected: invalid MIME '$mime' from file '{$file['name']}'");
        return false;
    }

    $ext      = $mime_map[$mime];
    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest     = rtrim($dest_dir, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        log_error("Failed to move uploaded file to $dest");
        return false;
    }
    return $filename;
}

// ─── PAGINATION ──────────────────────────────────────────────
function paginate(int $total, int $page, int $per_page = ITEMS_PER_PAGE): array {
    $total_pages = max(1, (int) ceil($total / $per_page));
    $page        = max(1, min($page, $total_pages));
    return [
        'total'       => $total,
        'per_page'    => $per_page,
        'page'        => $page,
        'total_pages' => $total_pages,
        'offset'      => ($page - 1) * $per_page,
    ];
}

// ─── NOTIFICATIONS ───────────────────────────────────────────
function add_notification(int $user_id, string $message, string $link = ''): void {
    db()->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)")
        ->execute([$user_id, $message, $link]);
}

function unread_count(int $user_id): int {
    $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$user_id]);
    return (int) $stmt->fetchColumn();
}

// ─── REFERENCE CODE ─────────────────────────────────────────
function generate_ref(): string {
    return 'ARU-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

// ─── DATE FORMAT ────────────────────────────────────────────
function fmt_date(string $d): string {
    return date('d M Y', strtotime($d));
}

// ─── TIME AGO ───────────────────────────────────────────────
function time_ago(string $datetime): string {
    $now = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

// ─── CATEGORIES & LOCATIONS (cached) ───────────────────────
function get_categories(): array {
    return db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
}

function get_locations(): array {
    return db()->query("SELECT * FROM locations ORDER BY name")->fetchAll();
}

// ─── ITEM STATS ─────────────────────────────────────────────
function get_item_stats(): array {
    return db()->query("
        SELECT
          SUM(status='open' AND type='lost')   AS lost_open,
          SUM(status='open' AND type='found')  AS found_open,
          SUM(status='claimed')                AS claimed,
          SUM(status='resolved')               AS resolved
        FROM items
    ")->fetch();
}

// ─── STATUS BADGE COLORS ────────────────────────────────────
function item_status_color(string $status): string {
    return match($status) {
        'open'     => 'secondary',
        'claimed'  => 'warning',
        'resolved' => 'success',
        'archived' => 'dark',
        default    => 'secondary',
    };
}

function item_type_color(string $type): string {
    return $type === 'lost' ? 'danger' : 'success';
}

function claim_status_color(string $status): string {
    return match($status) {
        'approved' => 'success',
        'rejected' => 'danger',
        default    => 'warning',
    };
}

// ─── ITEM QUERY BUILDER ─────────────────────────────────────
function build_item_query(string $where_sql, array $params, string $order, int $limit, int $offset): array {
    $sql = "
        SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, l.name AS loc_name, u.full_name AS reporter
        FROM items i
        JOIN categories c ON c.id = i.category_id
        JOIN locations  l ON l.id = i.location_id
        JOIN users      u ON u.id = i.user_id
        WHERE $where_sql
        ORDER BY i.created_at $order
        LIMIT $limit OFFSET $offset
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ─── KEYWORD MATCHING ───────────────────────────────────────
function extract_keywords(string $text): array {
    return array_unique(array_filter(
        explode(' ', strtolower($text)),
        fn($w) => strlen($w) > 3
    ));
}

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
            JOIN users u ON u.id = i.user_id
            WHERE i.type=? AND i.status='open' AND ($like_sql)";

    // Match score weighted: keyword hits, same category +50, same location +30, same date +20
    $possible_matches = [];
    $search = $pdo->prepare($sql);
    $search->execute(array_merge([$opposite], $like_vals));
    foreach ($search->fetchAll() as $row) {
        $score = 0;
        foreach ($new_keywords as $kw) {
            if (stripos($row['title'] . ' ' . $row['description'], $kw) !== false) {
                $score += 10;
            }
        }
        if ($cat && $row['category_id'] == $cat) $score += 50;
        if ($loc && $row['location_id'] == $loc) $score += 30;
        if ($date && $row['date_occurred'] === $date) $score += 20;
        if ($score >= 30) {
            $possible_matches[] = $row;
        }
    }

    if (empty($possible_matches)) return;

    require_once __DIR__ . '/mailer.php';

    foreach ($possible_matches as $m) {
        $dup = $pdo->prepare("SELECT id FROM match_log WHERE lost_item_id=? AND found_item_id=?");
        $lost_id  = $type === 'lost'  ? $new_id : $m['id'];
        $found_id = $type === 'found' ? $new_id : $m['id'];
        $dup->execute([$lost_id, $found_id]);
        if ($dup->fetch()) continue;

        $pdo->prepare("INSERT INTO match_log (lost_item_id, found_item_id) VALUES (?,?)")
            ->execute([$lost_id, $found_id]);

        $notify_user_id = $type === 'found' ? $m['user_id'] : $submitter['id'];
        $title_a = $type === 'found' ? $m['title'] : $title;
        $title_b = $type === 'found' ? $title : $m['title'];

        add_notification($notify_user_id,
            "Possible match found: \"$title_a\" may match \"$title_b\"",
            "/pages/item_detail.php?id=$found_id"
        );
        notify_match($m['email'], $m['full_name'], $title_a, $title_b, $found_id);
    }
}
