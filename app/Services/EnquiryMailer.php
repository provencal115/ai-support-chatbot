<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

final class EnquiryMailer
{
    public static function send(array $enquiry): array
    {
        $config = config('notifications');
        $mail = is_array($config) ? ($config['mail'] ?? []) : [];
        $recipient = NotificationSafety::emailAddress((string) ($config['admin_email'] ?? ''));
        $host = trim((string) ($mail['host'] ?? ''));
        $username = trim((string) ($mail['username'] ?? ''));
        $password = (string) ($mail['password'] ?? '');
        $from = NotificationSafety::emailAddress((string) ($mail['from_address'] ?? ''));
        if ($from === null) {
            $from = NotificationSafety::emailAddress($username);
        }
        $encryption = strtolower(trim((string) ($mail['encryption'] ?? 'tls')));
        $port = (int) ($mail['port'] ?? 587);

        if ($recipient === null || $host === '' || $username === '' || $password === '' || $from === null) {
            return self::skipped('Email notification setup is pending. Set MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, and NOTIFY_EMAIL.');
        }
        if (!in_array($encryption, ['tls', 'ssl'], true) || $port < 1 || $port > 65535) {
            return self::failed('MAIL_ENCRYPTION must be tls or ssl, and MAIL_PORT must be a valid port. No message was sent.');
        }

        self::loadLibrary();
        $phpMailer = new PHPMailer(true);
        try {
            $phpMailer->isSMTP();
            $phpMailer->Host = $host;
            $phpMailer->SMTPAuth = true;
            $phpMailer->Username = $username;
            $phpMailer->Password = $password;
            $phpMailer->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $phpMailer->Port = $port;
            $phpMailer->Timeout = 12;
            $phpMailer->SMTPDebug = 0;
            $phpMailer->CharSet = PHPMailer::CHARSET_UTF8;
            $phpMailer->setFrom($from, NotificationSafety::header((string) ($mail['from_name'] ?? 'Support desk')) ?: 'Support desk');
            $phpMailer->addAddress($recipient);
            $phpMailer->Subject = 'New Customer Support Enquiry';
            $replyTo = NotificationSafety::emailAddress((string) ($enquiry['email'] ?? ''));
            if ($replyTo !== null) {
                $phpMailer->addReplyTo($replyTo, NotificationSafety::header((string) ($enquiry['name'] ?? '')) ?: $replyTo);
            }
            $phpMailer->isHTML(true);
            $phpMailer->Body = self::htmlBody($enquiry);
            $phpMailer->AltBody = self::textBody($enquiry);
            $phpMailer->send();
            $phpMailer->smtpClose();
        } catch (\Throwable $exception) {
            try {
                $phpMailer->smtpClose();
            } catch (\Throwable) {
            }

            return self::failed(NotificationSafety::publicError($exception->getMessage()));
        }

        return ['ok' => true, 'status' => 'sent', 'error' => null];
    }

    private static function htmlBody(array $enquiry): string
    {
        $rows = [
            'Customer name' => (string) ($enquiry['name'] ?? ''),
            'Email' => (string) ($enquiry['email'] ?? ''),
            'Phone' => (string) ($enquiry['phone'] ?? ''),
            'Submitted' => NotificationSafety::submittedAt($enquiry),
        ];
        $html = '<div style="font-family:Georgia,serif;color:#1c1915;background:#f7f4ee;padding:24px;">';
        $html .= '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e4ddd2;padding:28px;">';
        $html .= '<p style="margin:0 0 8px;letter-spacing:.12em;text-transform:uppercase;font-size:12px;color:#5c564c;">Support desk</p>';
        $html .= '<h1 style="margin:0 0 18px;font-size:22px;font-weight:normal;">New customer support enquiry</h1>';
        $html .= '<table style="width:100%;border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:15px;">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td style="padding:8px 0;color:#5c564c;width:140px;vertical-align:top;">' . e($label) . '</td>';
            $html .= '<td style="padding:8px 0;vertical-align:top;">' . e($value) . '</td></tr>';
        }
        $html .= '</table>';
        $html .= '<h2 style="margin:22px 0 8px;font-size:16px;font-weight:normal;">Enquiry</h2>';
        $html .= '<p style="margin:0;white-space:pre-wrap;font-family:Calibri,Arial,sans-serif;font-size:15px;line-height:1.5;">' . e((string) ($enquiry['enquiry'] ?? '')) . '</p>';
        $html .= '</div></div>';

        return $html;
    }

    private static function textBody(array $enquiry): string
    {
        return "New customer support enquiry\n\n"
            . 'Customer name: ' . NotificationSafety::header((string) ($enquiry['name'] ?? '')) . "\n"
            . 'Email: ' . NotificationSafety::header((string) ($enquiry['email'] ?? '')) . "\n"
            . 'Phone: ' . NotificationSafety::header((string) ($enquiry['phone'] ?? '')) . "\n"
            . 'Submitted: ' . NotificationSafety::submittedAt($enquiry) . "\n\n"
            . "Enquiry:\n" . str_replace(["\r\n", "\r"], "\n", (string) ($enquiry['enquiry'] ?? '')) . "\n";
    }

    private static function skipped(string $message): array
    {
        return ['ok' => false, 'status' => 'skipped', 'error' => $message];
    }

    private static function failed(string $message): array
    {
        return ['ok' => false, 'status' => 'failed', 'error' => $message];
    }

    private static function loadLibrary(): void
    {
        require_once BASE_PATH . '/app/ThirdParty/PHPMailer/src/Exception.php';
        require_once BASE_PATH . '/app/ThirdParty/PHPMailer/src/PHPMailer.php';
        require_once BASE_PATH . '/app/ThirdParty/PHPMailer/src/SMTP.php';
    }
}
