<?php
if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}
// ============================================================
// includes/mailer.php — Email notifications via PHPMailer
// ============================================================
// Install PHPMailer:  composer require phpmailer/phpmailer
// ============================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/app.php';

function send_email(string $to, string $to_name, string $subject, string $body_html): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($to, $to_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = email_wrap($subject, $body_html);
        $mail->AltBody = strip_tags($body_html);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer error: " . $mail->ErrorInfo);
        return false;
    }
}

// ─── EMAIL TEMPLATES ────────────────────────────────────────
function email_wrap(string $title, string $content): string {
    return "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><style>
  body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px}
  .card{background:#fff;border-radius:8px;padding:32px;max-width:600px;margin:0 auto}
  .header{background:#1F3864;color:#fff;padding:20px 32px;border-radius:8px 8px 0 0;margin:-32px -32px 24px}
  .header h2{margin:0;font-size:18px}
  .btn{display:inline-block;background:#2E5496;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;margin-top:16px}
  .footer{font-size:12px;color:#999;margin-top:24px;text-align:center}
</style></head>
<body>
  <div class='card'>
    <div class='header'><h2>ARU Lost &amp; Found System</h2></div>
    $content
    <div class='footer'>Ardhi University &mdash; Lost &amp; Found System &mdash; <a href='" . APP_URL . "'>Visit System</a></div>
  </div>
</body></html>";
}

function notify_match(string $to, string $name, string $lost_title, string $found_title, int $found_id): void {
    send_email($to, $name, "Possible match found for: $lost_title",
        "<p>Dear $name,</p>
         <p>Good news! A found item that may match your lost report has been logged in the ARU Lost &amp; Found system.</p>
         <table style='width:100%;border-collapse:collapse'>
           <tr><td style='padding:8px;border:1px solid #eee;font-weight:bold'>Your lost item</td><td style='padding:8px;border:1px solid #eee'>$lost_title</td></tr>
           <tr><td style='padding:8px;border:1px solid #eee;font-weight:bold'>Found item</td><td style='padding:8px;border:1px solid #eee'>$found_title</td></tr>
         </table>
         <a href='" . APP_URL . "/pages/item_detail.php?id=$found_id' class='btn'>View Found Item</a>
         <p>If this is your item, please submit a claim through the system.</p>"
    );
}

function notify_claim_received(string $to, string $name, string $item_title, int $claim_id): void {
    send_email($to, $name, "New claim submitted on: $item_title",
        "<p>Dear $name,</p>
         <p>A user has submitted a claim on the item you reported as found: <strong>$item_title</strong>.</p>
         <a href='" . APP_URL . "/admin/dashboard.php' class='btn'>Review Claim</a>
         <p>Please log in to the system to review the claim details.</p>"
    );
}

function notify_claim_approved(string $to, string $name, string $item_title, string $ref_code): void {
    send_email($to, $name, "Your claim has been approved — $item_title",
        "<p>Dear $name,</p>
         <p>Your claim for <strong>$item_title</strong> has been <strong>approved</strong> by the administrator.</p>
         <p>Please visit the Ardhi University Security Post and present the reference code below to collect your item:</p>
         <p style='font-size:24px;font-weight:bold;color:#1F3864;text-align:center;padding:16px;background:#f0f4ff;border-radius:8px'>$ref_code</p>
         <p>Please bring your student/staff ID for identity verification.</p>"
    );
}

function notify_claim_rejected(string $to, string $name, string $item_title, string $reason): void {
    send_email($to, $name, "Update on your claim — $item_title",
        "<p>Dear $name,</p>
         <p>We regret to inform you that your claim for <strong>$item_title</strong> has not been approved at this time.</p>
         <p><strong>Reason:</strong> $reason</p>
         <p>If you believe this is incorrect, please contact the ARU Security Office directly.</p>"
    );
}

function notify_custody(string $to, string $name, string $item_title, int $item_id): void {
    send_email($to, $name, "Item moved to security custody — $item_title",
        "<p>Dear $name,</p>
         <p>The found item <strong>$item_title</strong> you reported has been moved to the security office custody.</p>
         <p>The item has been marked as claimed in the system. You can track its status through the portal.</p>
         <a href='" . APP_URL . "/pages/item_detail.php?id=$item_id' class='btn'>View Item Status</a>
         <p>Thank you for helping keep our campus honest!</p>"
    );
}

function notify_resolved(string $to, string $name, string $item_title, int $item_id): void {
    send_email($to, $name, "Item resolved — $item_title",
        "<p>Dear $name,</p>
         <p>The item <strong>$item_title</strong> has been marked as <strong>resolved</strong> in the ARU Lost &amp; Found system.</p>
         <p>Thank you for using the system to help return lost items on campus!</p>
         <a href='" . APP_URL . "/pages/item_detail.php?id=$item_id' class='btn'>View Details</a>"
    );
}
