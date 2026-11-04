<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'plat', 'no_hp'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ADMIN_RAM = 'admin_ram';

    public const SUPIR = 'supir';

    public function isAdminRam(): bool
    {
        return $this->role === self::ADMIN_RAM;
    }

    public function isSupir(): bool
    {
        return $this->role === self::SUPIR;
    }

    /** Halaman awal sesuai peran. */
    public function beranda(): string
    {
        return $this->isAdminRam() ? route('admin.kirim') : route('supir.index');
    }

    public function tugas()
    {
        return $this->hasMany(Pengiriman::class, 'supir_id');
    }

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
        ];
    }
}
