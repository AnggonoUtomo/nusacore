<?php

namespace App\Modules\System\LoginLog\Domain;

use Symfony\Component\HttpFoundation\IpUtils;

class LoginPrivacy
{
    public const OUTCOMES = ['success' => 'Berhasil', 'failure' => 'Gagal', 'blocked' => 'Diblokir', 'logout' => 'Keluar'];

    public static function identifier(string $value): string
    {
        $first = mb_substr(trim($value), 0, 1);

        return ($first !== '' && preg_match('/^[\pL\pN]$/u', $first) ? $first : '*').'***@***';
    }

    public static function browser(string $value): string
    {
        return match (true) {
            $value === 'Edge' || str_contains($value, 'Edg/') => 'Edge',
            $value === 'Firefox' || str_contains($value, 'Firefox/') => 'Firefox',
            $value === 'Chrome' || str_contains($value, 'Chrome/') => 'Chrome',
            $value === 'Safari' || str_contains($value, 'Safari/') => 'Safari',
            default => 'Lainnya',
        };
    }

    public static function ip(?string $value): ?string
    {
        return $value && filter_var($value, FILTER_VALIDATE_IP) ? IpUtils::anonymize($value) : null;
    }
}
