<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;

final class CustomerSession
{
    public static function current(): array
    {
        static $customer = null;
        if ($customer !== null) {
            return $customer;
        }

        $token = $_COOKIE['customer_token'] ?? '';
        if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) === 1) {
            $found = Customer::findByToken($token);
            if ($found !== null) {
                $customer = $found;

                return $customer;
            }
        }

        $token = bin2hex(random_bytes(32));
        $customer = Customer::create($token);
        $path = base_path();
        setcookie('customer_token', $token, [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => $path !== '' ? $path : '/',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['customer_token'] = $token;

        return $customer;
    }
}
