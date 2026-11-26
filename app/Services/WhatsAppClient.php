<?php

declare(strict_types=1);

namespace App\Services;

final class WhatsAppClient
{
    public static function send(array $enquiry): array
    {
        $config = config('notifications');
        $whatsapp = is_array($config) ? ($config['whatsapp'] ?? []) : [];
        $token = trim((string) ($whatsapp['token'] ?? ''));
        $phoneNumberId = trim((string) ($whatsapp['phone_number_id'] ?? ''));
        $businessAccountId = trim((string) ($whatsapp['business_account_id'] ?? ''));
        $template = trim((string) ($whatsapp['template'] ?? ''));
        $language = trim((string) ($whatsapp['language'] ?? 'en_US'));
        $version = trim((string) ($whatsapp['version'] ?? 'v21.0'));
        $recipient = preg_replace('/\D+/', '', (string) ($config['whatsapp_number'] ?? '')) ?? '';

        if ($token === '' || $phoneNumberId === '' || $businessAccountId === '') {
            return self::skipped('WhatsApp notification setup is pending. Add WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID, and WHATSAPP_BUSINESS_ACCOUNT_ID. No message was sent.');
        }
        if (!preg_match('/^\d{6,20}$/', $phoneNumberId) || !preg_match('/^\d{6,20}$/', $businessAccountId)) {
            return self::failed('The WhatsApp phone number ID or business account ID is not valid. No message was sent.');
        }
        if (!preg_match('/^\d{8,15}$/', $recipient)) {
            return self::failed('WHATSAPP_ADMIN_NUMBER is not a valid international number. No message was sent.');
        }
        if ($template === '') {
            return self::skipped('WhatsApp notification setup is pending an approved message template. Set WHATSAPP_TEMPLATE_NAME. Business-initiated alerts were not sent.');
        }
        if (!preg_match('/^[a-z0-9_]{1,512}$/', $template) || !preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/', $language)) {
            return self::failed('WHATSAPP_TEMPLATE_NAME or WHATSAPP_TEMPLATE_LANGUAGE is not valid. No message was sent.');
        }
        if (!preg_match('/^v\d+\.\d+$/', $version)) {
            $version = 'v21.0';
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => $language],
                'components' => [[
                    'type' => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => NotificationSafety::whatsappParameter((string) ($enquiry['name'] ?? ''))],
                        ['type' => 'text', 'text' => NotificationSafety::whatsappParameter((string) ($enquiry['email'] ?? ''))],
                        ['type' => 'text', 'text' => NotificationSafety::whatsappParameter((string) ($enquiry['phone'] ?? ''))],
                        ['type' => 'text', 'text' => NotificationSafety::whatsappParameter((string) ($enquiry['enquiry'] ?? ''))],
                        ['type' => 'text', 'text' => NotificationSafety::whatsappParameter(NotificationSafety::submittedAt($enquiry))],
                    ],
                ]],
            ],
        ];

        $url = 'https://graph.facebook.com/' . $version . '/' . $phoneNumberId . '/messages';
        $body = json_encode($payload);
        if ($body === false) {
            return self::failed('The WhatsApp notification could not be prepared. No message was sent.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            return self::failed('The WhatsApp notification could not be started. No message was sent.');
        }
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $response = curl_exec($handle);
        $curlError = curl_error($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if ($response === false) {
            return self::failed(NotificationSafety::publicError($curlError !== '' ? $curlError : 'The WhatsApp service could not be reached.'));
        }

        $decoded = json_decode((string) $response, true);
        $messageId = is_array($decoded) ? (string) ($decoded['messages'][0]['id'] ?? '') : '';
        if ($statusCode >= 200 && $statusCode < 300 && $messageId !== '') {
            return ['ok' => true, 'status' => 'sent', 'error' => null];
        }

        $apiMessage = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : '';
        if ($apiMessage === '') {
            $apiMessage = 'WhatsApp did not accept the notification.';
        }

        return self::failed(NotificationSafety::publicError($apiMessage));
    }

    private static function skipped(string $message): array
    {
        return ['ok' => false, 'status' => 'skipped', 'error' => $message];
    }

    private static function failed(string $message): array
    {
        return ['ok' => false, 'status' => 'failed', 'error' => $message];
    }
}
