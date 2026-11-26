<?php

declare(strict_types=1);

$whatsappNumber = preg_replace('/\D+/', '', (string) env('WHATSAPP_ADMIN_NUMBER', '233558478203')) ?? '';

return [
    'admin_email' => trim((string) env('NOTIFY_EMAIL', 'provencalisaac30@gmail.com')),
    'whatsapp_number' => $whatsappNumber,
    'whatsapp_display' => $whatsappNumber === '' ? '' : '+' . $whatsappNumber,
    'mail' => [
        'host' => trim((string) env('MAIL_HOST', '')),
        'port' => (int) env('MAIL_PORT', 587),
        'username' => trim((string) env('MAIL_USERNAME', '')),
        'password' => (string) env('MAIL_PASSWORD', ''),
        'encryption' => strtolower(trim((string) env('MAIL_ENCRYPTION', 'tls'))),
        'from_address' => trim((string) env('MAIL_FROM_ADDRESS', '')),
        'from_name' => trim((string) env('MAIL_FROM_NAME', 'Support desk')),
    ],
    'whatsapp' => [
        'token' => trim((string) env('WHATSAPP_ACCESS_TOKEN', '')),
        'phone_number_id' => trim((string) env('WHATSAPP_PHONE_NUMBER_ID', '')),
        'business_account_id' => trim((string) env('WHATSAPP_BUSINESS_ACCOUNT_ID', '')),
        'template' => trim((string) env('WHATSAPP_TEMPLATE_NAME', '')),
        'language' => trim((string) env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US')),
        'version' => trim((string) env('WHATSAPP_API_VERSION', 'v21.0')),
    ],
];
