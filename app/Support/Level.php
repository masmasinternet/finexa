<?php

namespace App\Support;

/**
 * Jenjang jabatan. Semakin kecil rank, semakin tinggi kewenangannya.
 */
class Level
{
    public const SUPER_ADMIN = 'super_admin';
    public const DIRECTOR = 'director';
    public const MANAGER = 'manager';
    public const LEAD = 'lead';
    public const SENIOR = 'senior';
    public const STAFF = 'staff';
    public const JUNIOR = 'junior';

    public const RANKS = [
        self::SUPER_ADMIN => 0,
        self::DIRECTOR => 1,
        self::MANAGER => 2,
        self::LEAD => 3,
        self::SENIOR => 4,
        self::STAFF => 5,
        self::JUNIOR => 6,
    ];

    public const LABELS = [
        self::SUPER_ADMIN => 'Super Admin',
        self::DIRECTOR => 'Direktur',
        self::MANAGER => 'Manager',
        self::LEAD => 'Lead',
        self::SENIOR => 'Senior',
        self::STAFF => 'Staff',
        self::JUNIOR => 'Junior',
    ];

    public static function rank(?string $level): int
    {
        return self::RANKS[$level] ?? 99;
    }

    public static function label(?string $level): string
    {
        return self::LABELS[$level] ?? ucfirst((string) $level);
    }

    /** Level yang boleh diberikan oleh user dengan level $by (harus lebih rendah). */
    public static function assignableBy(string $by): array
    {
        $r = self::rank($by);

        return array_filter(self::LABELS, fn ($label, $key) => $by === self::SUPER_ADMIN || self::rank($key) > $r, ARRAY_FILTER_USE_BOTH);
    }
}
