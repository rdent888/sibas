<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Sederhana: filter menyimpan user aktif API di static property,
 * controller mengambilnya lewat ApiAuth::user().
 */
final class ApiAuth
{
    public static ?array $user = null;

    public static function user(): ?array
    {
        return self::$user;
    }
}