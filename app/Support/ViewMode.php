<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Mengingat pilihan tampilan data (tabel/daftar/kartu/papan) per halaman lewat cookie. */
class ViewMode
{
    public static function resolve(Request $request, string $page, array $allowed, ?string $default = null): string
    {
        $default ??= $allowed[0];
        $key = 'finexa_view_'.$page;
        $v = $request->query('view');
        if ($v && in_array($v, $allowed, true)) {
            Cookie::queue($key, $v, 60 * 24 * 365);

            return $v;
        }
        $c = $request->cookie($key);

        return in_array($c, $allowed, true) ? $c : $default;
    }
}
