<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasUlids;

    protected $fillable = ['code', 'name', 'short_name', 'is_holding', 'npwp', 'is_pkp', 'ownership_pct', 'doc_prefix', 'theme', 'address', 'phone', 'email', 'email_domains', 'allow_registration', 'is_active', 'logo_path', 'letterhead_path', 'letterhead_top', 'letterhead_bottom'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_holding' => 'boolean', 'allow_registration' => 'boolean', 'is_pkp' => 'boolean', 'ownership_pct' => 'decimal:2'];
    }

    public function logoUrl(): string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : asset(\App\Support\Themes::LIST[$this->themeKey()]['logo']);
    }

    /** Logo untuk sidebar: versi animasi (diputar sekali saat halaman dibuka) bila tersedia. */
    public function sidebarLogoUrl(): string
    {
        $anim = \App\Support\Themes::LIST[$this->themeKey()]['anim'] ?? null;

        return (! $this->logo_path && $anim) ? asset($anim) : $this->logoUrl();
    }

    /** Domain email resmi perusahaan, mis. ['rasibintang.net.id']. */
    public function domains(): array
    {
        return array_values(array_filter(array_map(fn ($d) => strtolower(trim(ltrim(trim($d), '@'))), explode(',', (string) $this->email_domains))));
    }

    /** Email sesuai domain perusahaan (selalu true bila domain belum diatur). */
    public function acceptsEmail(?string $email): bool
    {
        $domains = $this->domains();
        if (! $domains) {
            return true;
        }
        $d = strtolower(substr(strrchr((string) $email, '@') ?: '', 1));

        return in_array($d, $domains, true);
    }

    /** Perusahaan aktif pemilik domain email tsb. */
    public static function forEmail(?string $email): ?self
    {
        $d = strtolower(substr(strrchr((string) $email, '@') ?: '', 1));
        if (! $d) {
            return null;
        }

        return static::where('is_active', true)->whereNotNull('email_domains')->get()->first(fn ($c) => in_array($d, $c->domains(), true));
    }

    public function themeKey(): string
    {
        return \App\Support\Themes::key($this->theme);
    }

    /** Logo berlatar gelap (bawaan Sigmatel) — ditaruh di kotak gelap. */
    public function hasDarkLogo(): bool
    {
        return ! $this->logo_path && in_array($this->themeKey(), \App\Support\Themes::DARK_LOGO, true);
    }

    public function letterheadUrl(): string
    {
        return $this->letterhead_path ? asset('storage/'.$this->letterhead_path) : asset('images/kop-default.jpg');
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(Division::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function cashAccounts(): HasMany
    {
        return $this->hasMany(CashAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function closings(): HasMany
    {
        return $this->hasMany(DailyClosing::class);
    }

    /** Nama singkat untuk tabel rekap (mis. "Rasi Bintang"). */
    public function shortName(): string
    {
        return $this->short_name ?: trim(preg_replace('/^PT\.?\s+/i', '', $this->name));
    }

    /** Perusahaan turunan yang direkap oleh MSA. */
    public static function subsidiaries()
    {
        return static::where('is_holding', false)->where('is_active', true)->orderBy('code')->get();
    }

    public static function holding(): ?self
    {
        return static::where('is_holding', true)->orderBy('code')->first();
    }
}
