<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Admin;

final class AuthService
{
    private const DUMMY_HASH = '$2y$10$JpFSs8RDly3DZuWX/igzz.loV3gMmKeISyCakZ57haI6NoHeYR/FW';

    public function attempt(string $email, string $password): ?array
    {
        $admin = Admin::findByEmail(mb_strtolower(trim($email)));
        $hash = is_array($admin) ? (string) $admin['password_hash'] : self::DUMMY_HASH;
        $valid = password_verify($password, $hash);

        if (
            !is_array($admin)
            || !$valid
            || (int) $admin['is_active'] !== 1
            || !in_array($admin['role'], ['admin', 'agent'], true)
        ) {
            return null;
        }

        return $admin;
    }
}
