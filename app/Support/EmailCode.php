<?php

namespace App\Support;

use App\Mail\VerificationCodeMail;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Kode verifikasi email 6 digit untuk pendaftaran akun & reset password.
 * Berlaku 10 menit, maksimal 5 kali salah, kirim ulang setelah 60 detik.
 */
class EmailCode
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;
    /** Kode aktivasi akun baru berlaku lebih lama (3 hari) karena dikirim saat admin membuat akun. */
    public const ACTIVATE_TTL_MINUTES = 60 * 24 * 3;

    public static function ttl(string $purpose): int
    {
        return $purpose === 'activate' ? self::ACTIVATE_TTL_MINUTES : self::TTL_MINUTES;
    }

    public static function ttlLabel(string $purpose): string
    {
        return $purpose === 'activate' ? '3 hari' : self::TTL_MINUTES.' menit';
    }

    /** Kirim kode baru. Mengembalikan sisa detik tunggu bila terlalu cepat (0 = terkirim). */
    public static function send(string $email, string $purpose, ?Company $company = null, ?string $linkRoute = null): int
    {
        $email = strtolower(trim($email));
        $last = DB::table('email_codes')->where('email', $email)->where('purpose', $purpose)->orderByDesc('id')->first();
        if ($last && ! $last->used_at && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($last->created_at), true) < self::RESEND_SECONDS) {
            return (int) ceil(self::RESEND_SECONDS - now()->diffInSeconds(\Illuminate\Support\Carbon::parse($last->created_at), true));
        }
        $code = (string) random_int(100000, 999999);
        DB::table('email_codes')->where('email', $email)->where('purpose', $purpose)->whereNull('used_at')->update(['used_at' => now()]);
        DB::table('email_codes')->insert([
            'id' => (string) \Illuminate\Support\Str::ulid(), 'email' => $email, 'purpose' => $purpose, 'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::ttl($purpose)), 'ip' => request()?->ip(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Mail::to($email)->send(new VerificationCodeMail($code, $purpose, $company ?? Company::forEmail($email),
            $linkRoute ? route($linkRoute, ['email' => $email, 'code' => $code]) : null));

        return 0;
    }

    /** Cek kode. Mengembalikan null bila benar, atau pesan kesalahan. Kode yang benar langsung dipakai (sekali pakai). */
    public static function verify(string $email, string $purpose, string $code): ?string
    {
        $email = strtolower(trim($email));
        $row = DB::table('email_codes')->where('email', $email)->where('purpose', $purpose)->whereNull('used_at')->orderByDesc('id')->first();
        if (! $row) {
            return 'Kode tidak ditemukan. Silakan kirim ulang kode.';
        }
        if (now()->gt($row->expires_at)) {
            return 'Kode sudah kedaluwarsa. Silakan kirim ulang kode.';
        }
        if ($row->attempts >= self::MAX_ATTEMPTS) {
            return 'Terlalu banyak percobaan. Silakan kirim ulang kode.';
        }
        if (! Hash::check(trim($code), $row->code_hash)) {
            DB::table('email_codes')->where('id', $row->id)->increment('attempts');
            $left = self::MAX_ATTEMPTS - $row->attempts - 1;

            return $left > 0 ? "Kode salah. Sisa percobaan: $left." : 'Terlalu banyak percobaan. Silakan kirim ulang kode.';
        }
        DB::table('email_codes')->where('id', $row->id)->update(['used_at' => now(), 'updated_at' => now()]);

        return null;
    }
}
