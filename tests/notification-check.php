<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Models\EnquiryNotification;
use App\Models\SupportEnquiry;
use App\Services\EnquiryNotifier;
use App\Services\NotificationSafety;
use PHPMailer\PHPMailer\PHPMailer;

$simulate = in_array('--simulate', $argv ?? [], true);
$secrets = ['invalid-test-secret', 'invalid-test-token'];

$injected = NotificationSafety::emailAddress("customer@example.com\r\nBcc: evil@example.com");
$clean = NotificationSafety::emailAddress('customer@example.com');
require_once BASE_PATH . '/app/ThirdParty/PHPMailer/src/Exception.php';
require_once BASE_PATH . '/app/ThirdParty/PHPMailer/src/PHPMailer.php';
require_once BASE_PATH . '/app/ThirdParty/PHPMailer/src/SMTP.php';
$mail = new PHPMailer(true);
$mail->setFrom('desk@example.com', NotificationSafety::header("Desk\r\nBcc: evil@example.com"));
$mail->addAddress('provencalisaac30@gmail.com');
$mail->Subject = 'New Customer Support Enquiry';
$mail->Body = 'Header check';
$mail->preSend();
$mime = $mail->getSentMIMEMessage();
$headerBlocked = $injected === null
    && $clean === 'customer@example.com'
    && preg_match('/^Bcc:/mi', $mime) !== 1;

echo 'header_injection=' . ($headerBlocked ? 'blocked' : 'failed') . PHP_EOL;

$before = enquirySnapshot();
$label = $simulate ? 'Failure simulation' : 'Configuration check';
$id = SupportEnquiry::create(
    null,
    null,
    $label,
    'notify-test@example.com',
    '+233200000000',
    $label . ' for the support notification work. This enquiry must stay in the database.'
);
$delivery = EnquiryNotifier::dispatch($id);
$email = EnquiryNotification::status($id, 'email');
$whatsapp = EnquiryNotification::status($id, 'whatsapp');
$emailError = notificationError($id, 'email');
$whatsappError = notificationError($id, 'whatsapp');

echo 'enquiry_id=' . $id . PHP_EOL;
echo 'enquiry_saved=' . (SupportEnquiry::find($id) !== null ? 'yes' : 'no') . PHP_EOL;
echo 'email_status=' . ($email ?? 'missing') . PHP_EOL;
echo 'whatsapp_status=' . ($whatsapp ?? 'missing') . PHP_EOL;
echo 'email_rows=' . EnquiryNotification::countFor($id, 'email') . PHP_EOL;
echo 'whatsapp_rows=' . EnquiryNotification::countFor($id, 'whatsapp') . PHP_EOL;
echo 'email_secret_in_error=' . (containsSecret($emailError, $secrets) ? 'yes' : 'no') . PHP_EOL;
echo 'whatsapp_secret_in_error=' . (containsSecret($whatsappError, $secrets) ? 'yes' : 'no') . PHP_EOL;
echo 'email_error=' . safeDetail($emailError, $secrets) . PHP_EOL;
echo 'whatsapp_error=' . safeDetail($whatsappError, $secrets) . PHP_EOL;

if (!$simulate) {
    $retry = EnquiryNotifier::retry($id, 'email');
    echo 'retry_email_status=' . (EnquiryNotification::status($id, 'email') ?? 'missing') . PHP_EOL;
    echo 'retry_email_rows=' . EnquiryNotification::countFor($id, 'email') . PHP_EOL;
    echo 'retry_result=' . $retry['status'] . PHP_EOL;

    Database::execute(
        "UPDATE enquiry_notifications
         SET status = 'sent', sent_at = TIMESTAMP WITH TIME ZONE '2026-01-01 00:00:00+00', error_message = NULL
         WHERE enquiry_id = ? AND channel = 'email'",
        [$id]
    );
    $sentBefore = Database::one(
        'SELECT status, sent_at FROM enquiry_notifications WHERE enquiry_id = ? AND channel = ?',
        [$id, 'email']
    );
    $duplicate = EnquiryNotifier::retry($id, 'email');
    $sentAfter = Database::one(
        'SELECT status, sent_at FROM enquiry_notifications WHERE enquiry_id = ? AND channel = ?',
        [$id, 'email']
    );
    $blocked = $duplicate['status'] === 'sent'
        && $sentBefore !== null
        && $sentAfter !== null
        && $sentBefore['status'] === 'sent'
        && $sentAfter['status'] === 'sent'
        && (string) $sentBefore['sent_at'] === (string) $sentAfter['sent_at']
        && EnquiryNotification::countFor($id, 'email') === 1;
    echo 'duplicate_blocked=' . ($blocked ? 'yes' : 'no') . PHP_EOL;
    Database::execute(
        "UPDATE enquiry_notifications
         SET status = 'skipped', sent_at = NULL, error_message = ?
         WHERE enquiry_id = ? AND channel = 'email'",
        [$emailError, $id]
    );
    echo 'email_status_restored=' . (EnquiryNotification::status($id, 'email') ?? 'missing') . PHP_EOL;
}

$after = enquirySnapshot();
$unchanged = true;
foreach ($before as $rowId => $row) {
    if (!isset($after[$rowId]) || $after[$rowId] !== $row) {
        $unchanged = false;
    }
}
echo 'prior_enquiries_unchanged=' . ($unchanged ? 'yes' : 'no') . PHP_EOL;
echo 'dispatch_email=' . ($delivery['email']['status'] ?? '') . PHP_EOL;
echo 'dispatch_whatsapp=' . ($delivery['whatsapp']['status'] ?? '') . PHP_EOL;

exit($headerBlocked && $unchanged && SupportEnquiry::find($id) !== null ? 0 : 1);

function enquirySnapshot(): array
{
    $rows = Database::select(
        'SELECT id, customer_id, conversation_id, name, email, phone, enquiry, status, admin_notes
         FROM support_enquiries
         ORDER BY id'
    );
    $snapshot = [];
    foreach ($rows as $row) {
        $snapshot[(int) $row['id']] = $row;
    }

    return $snapshot;
}

function notificationError(int $enquiryId, string $channel): string
{
    $row = Database::one(
        'SELECT error_message FROM enquiry_notifications WHERE enquiry_id = ? AND channel = ?',
        [$enquiryId, $channel]
    );

    return trim((string) ($row['error_message'] ?? ''));
}

function containsSecret(string $text, array $secrets): bool
{
    foreach ($secrets as $secret) {
        if ($secret !== '' && str_contains($text, $secret)) {
            return true;
        }
    }

    return false;
}

function safeDetail(string $text, array $secrets): string
{
    if (containsSecret($text, $secrets)) {
        return '[withheld because it contained a test secret]';
    }
    $text = str_replace(["\r", "\n"], ' ', $text);

    return mb_substr($text, 0, 180);
}
