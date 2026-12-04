<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Role di dalam toko. 'superadmin' (pemilik platform SaaS, toko_id null) di luar daftar ini. */
    public const ROLE = ['owner', 'kasir', 'kurir'];

    /**
     * Dibatasi ke toko aktif HANYA bila toko aktif sudah ada (fail-open), karena login & pemuatan user
     * dari sesi/token terjadi sebelum toko diketahui. Daftar user/kurir tetap aman: selalu setelah login.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('toko', function ($q) {
            if ($id = Pengaturan::idAktif()) {
                $q->where($q->qualifyColumn('toko_id'), $id);
            }
        });

        static::creating(fn (User $u) => $u->role === 'superadmin' || $u->toko_id ??= Pengaturan::idAktif());
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Pengaturan::class, 'toko_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'no_hp',
        'foto',
        'aktif',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    protected $appends = ['foto_url'];

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isKurir(): bool
    {
        return $this->role === 'kurir';
    }

    public function scopeKurirAktif($q)
    {
        return $q->where('role', 'kurir')->where('aktif', true)->orderBy('name');
    }
}
