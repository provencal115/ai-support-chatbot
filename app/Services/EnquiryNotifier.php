<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EnquiryNotification;
use App\Models\SupportEnquiry;
use Throwable;

final class EnquiryNotifier
{
    public static function dispatch(int $enquiryId): array
    {
        return [
            'email' => self::attempt($enquiryId, 'email'),
            'whatsapp' => self::attempt($enquiryId, 'whatsapp'),
        ];
    }

    public static function retry(int $enquiryId, string $channel): array
    {
        return self::attempt($enquiryId, $channel);
    }

    public static function customerMessage(array $delivery): string
    {
        $email = (string) ($delivery['email']['status'] ?? '');
        $whatsapp = (string) ($delivery['whatsapp']['status'] ?? '');
        if ($email === 'sent' && $whatsapp === 'sent') {
            return 'Your enquiry has been saved. The support desk was notified by email and WhatsApp.';
        }
        if ($email === 'sent') {
            return 'Your enquiry has been saved. The support desk was notified by email.';
        }
        if ($whatsapp === 'sent') {
            return 'Your enquiry has been saved. The support desk was notified on WhatsApp.';
        }

        return 'Your enquiry has been saved for the support team.';
    }

    private static function attempt(int $enquiryId, string $channel): array
    {
        $enquiry = SupportEnquiry::find($enquiryId);
        if ($enquiry === null) {
            return self::result(false, 'missing', 'Enquiry not found.');
        }

        $current = (string) ($enquiry[$channel . '_status'] ?? '');
        if ($current === 'sent') {
            return self::result(true, 'sent', self::label($channel) . ' was already sent. It was not sent again.');
        }
        if ($current === 'sending') {
            return self::result(false, 'sending', self::label($channel) . ' is already being sent. It was not sent again.');
        }
        if (!EnquiryNotification::claim($enquiryId, $channel)) {
            $after = EnquiryNotification::status($enquiryId, $channel);
            if ($after === 'sent') {
                return self::result(true, 'sent', self::label($channel) . ' was already sent. It was not sent again.');
            }

            return self::result(false, $after ?? 'sending', self::label($channel) . ' is already being sent. It was not sent again.');
        }

        try {
            $sent = $channel === 'email' ? EnquiryMailer::send($enquiry) : WhatsAppClient::send($enquiry);
        } catch (Throwable $exception) {
            $sent = [
                'ok' => false,
                'status' => 'failed',
                'error' => NotificationSafety::publicError($exception->getMessage()),
            ];
        }

        $status = (string) ($sent['status'] ?? 'failed');
        if (!in_array($status, ['sent', 'failed', 'skipped'], true)) {
            $status = 'failed';
        }
        $error = $status === 'sent' ? null : NotificationSafety::publicError((string) ($sent['error'] ?? 'The notification could not be sent.'));
        EnquiryNotification::finish($enquiryId, $channel, $status, $error);
        app_log($status === 'failed' ? 'error' : 'info', 'Enquiry notification ' . $channel . ' ' . $status . '.', [
            'enquiry_id' => (string) $enquiryId,
            'error' => (string) ($error ?? ''),
        ]);

        if ($status === 'sent') {
            return self::result(true, 'sent', self::label($channel) . ' was accepted for delivery.');
        }

        return self::result(false, $status, $error ?? 'The notification could not be sent. The enquiry is still saved.');
    }

    private static function label(string $channel): string
    {
        return $channel === 'email' ? 'The email notification' : 'The WhatsApp notification';
    }

    private static function result(bool $ok, string $status, string $message): array
    {
        return ['ok' => $ok, 'status' => $status, 'message' => $message];
    }
}
