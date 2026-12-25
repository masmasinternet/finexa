<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use App\Support\Level;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasUlids, Notifiable;

    protected $fillable = [
        'company_id', 'division_id', 'supervisor_id', 'level', 'position',
        'name', 'username', 'email', 'phone', 'password', 'is_active', 'last_login_at', 'activated_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::creating(function (User $u) {
            // Username hanya untuk keperluan internal, dibuat otomatis dari email.
            if (! $u->username) {
                $u->username = static::makeUsername((string) $u->email);
            }
            // Akun yang dibuat dengan password (seeder / admin isi manual) langsung dianggap aktif.
            if ($u->password && ! $u->activated_at) {
                $u->activated_at = now();
            }
        });
    }

    public static function makeUsername(string $email): string
    {
        $base = \Illuminate\Support\Str::of(strstr($email, '@', true) ?: $email)->lower()->replaceMatches('/[^a-z0-9_.-]/', '')->limit(40, '')->toString() ?: 'user';
        $name = $base;
        for ($i = 2; static::where('username', $name)->exists(); $i++) {
            $name = $base.$i;
        }

        return $name;
    }

    /** Belum mengaktifkan akun (belum membuat password lewat email). */
    public function needsActivation(): bool
    {
        return false; // v1.5: fitur aktivasi dihapus, akun langsung aktif dengan password dari admin
    }

    /** Mendaftar sendiri lewat verifikasi email dan belum disetujui admin. */
    public function isPendingActivation(): bool
    {
        return ! $this->is_active && $this->activated_at && $this->email_verified_at && ! $this->last_login_at;
    }

    public function scopePendingActivation($q)
    {
        return $q->where('is_active', false)->whereNotNull('activated_at')->whereNotNull('email_verified_at')->whereNull('last_login_at');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    /** Pengguna dari perusahaan induk (Management Satu Atap) — dapat melihat rekap seluruh grup. */
    public function isHoldingUser(): bool
    {
        return (bool) $this->company?->is_holding;
    }

    public function rank(): int
    {
        return Level::rank($this->level);
    }

    public function levelLabel(): string
    {
        return Level::label($this->level);
    }

    public function isSuperAdmin(): bool
    {
        return $this->level === Level::SUPER_ADMIN;
    }

    /** Minimal setara level tertentu (mis. atLeast('lead') true untuk lead, manager, direktur, admin). */
    public function atLeast(string $level): bool
    {
        return $this->rank() <= Level::rank($level);
    }

    /** Boleh melakukan aksi sesuai kebijakan akses (App\Support\Policy) perusahaan aktif. */
    public function allows(string $policy): bool
    {
        return $this->isSuperAdmin() || $this->atLeast(\App\Support\Policy::min($policy, \App\Support\Access::companyId($this)));
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}
