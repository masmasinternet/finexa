<?php

namespace App\Support;

/** Tema warna tampilan per perusahaan (mengikuti identitas logo). */
class Themes
{
    public const LIST = [
        'msa' => ['label' => 'Management Satu Atap — Biru Tua & Emas', 'logo' => 'images/logo-msa.png', 'swatch' => ['#1e2f5c', '#c9972b']],
        'rasibintang' => ['label' => 'Rasi Bintang — Merah & Putih', 'logo' => 'images/logo.png', 'anim' => 'images/logo-anim.gif', 'swatch' => ['#ed1c24', '#ff8a00']],
        'fiberone' => ['label' => 'Fiberone — Merah & Hitam', 'logo' => 'images/logo-fiberone.png', 'swatch' => ['#ed1c24', '#231f20']],
        'sigmatel' => ['label' => 'Sigmatel — Biru Tua & Cyan', 'logo' => 'images/logo-sigmatel.png', 'swatch' => ['#1f3680', '#06c3ea']],
        'antares' => ['label' => 'Antares — Ungu & Emas', 'logo' => 'images/logo-antares.png', 'swatch' => ['#4a318f', '#cf9a2e']],
        'fiberstore' => ['label' => 'Fiberstore — Biru Muda & Biru Tua', 'logo' => 'images/logo-fiberstore.png', 'swatch' => ['#1fa3b4', '#213466']],
    ];

    /** Logo yang latarnya gelap (ditaruh di kotak gelap, tidak diubah di mode gelap). */
    public const DARK_LOGO = [];

    public static function key(?string $theme): string
    {
        return array_key_exists((string) $theme, self::LIST) ? $theme : 'rasibintang';
    }
}
