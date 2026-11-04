<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'pengiriman')]
#[Fillable([
    'admin_id', 'supir_id', 'pks_id', 'plat', 'tonase', 'waktu_panen', 'estimasi_menit', 'status',
    'dikirim_at', 'berangkat_at', 'tiba_at', 'berangkat_lat', 'berangkat_lng', 'tiba_lat', 'tiba_lng',
    'jarak_tiba_km', 'umur_jam', 'alb', 'status_mutu',
])]
class Pengiriman extends Model
{
    public const MENUNGGU = 'menunggu';

    public const BERANGKAT = 'berangkat';

    public const TIBA = 'tiba';

    protected function casts(): array
    {
        return [
            'admin_id' => 'integer',
            'supir_id' => 'integer',
            'tonase' => 'float',
            'estimasi_menit' => 'float',
            'waktu_panen' => 'datetime',
            'dikirim_at' => 'datetime',
            'berangkat_at' => 'datetime',
            'tiba_at' => 'datetime',
            'berangkat_lat' => 'float',
            'berangkat_lng' => 'float',
            'tiba_lat' => 'float',
            'tiba_lng' => 'float',
            'jarak_tiba_km' => 'float',
            'umur_jam' => 'float',
            'alb' => 'float',
        ];
    }

    public function pks()
    {
        return $this->belongsTo(Pks::class, 'pks_id', 'id_pks');
    }

    public function supir()
    {
        return $this->belongsTo(User::class, 'supir_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** Perkiraan jam tiba dari waktu berangkat + estimasi model. */
    public function perkiraanTiba()
    {
        return $this->berangkat_at?->copy()->addSeconds((int) round($this->estimasi_menit * 60));
    }

    /** Durasi perjalanan nyata dalam menit (null jika belum tiba). */
    public function durasiMenit(): ?float
    {
        if (! $this->berangkat_at || ! $this->tiba_at) {
            return null;
        }

        return round($this->berangkat_at->diffInSeconds($this->tiba_at) / 60, 1);
    }
}
