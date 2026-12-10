<?php

namespace App\Models;

use App\Services\MutuTbs;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'pengiriman')]
#[Fillable([
    'admin_id', 'supir_id', 'pks_id', 'plat', 'tonase', 'waktu_panen', 'fraksi', 'asal_lat', 'asal_lng', 'asal_akurasi_m',
    'estimasi_menit', 'estimasi_dari_menit', 'status', 'dikirim_at', 'berangkat_at', 'tiba_at', 'bongkar_at',
    'berangkat_lat', 'berangkat_lng', 'tiba_lat', 'tiba_lng', 'jarak_tiba_km', 'umur_jam', 'alb', 'status_mutu',
    'umur_bongkar_jam', 'alb_bongkar', 'status_mutu_bongkar',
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
            'fraksi' => 'integer',
            'asal_lat' => 'float',
            'asal_lng' => 'float',
            'asal_akurasi_m' => 'integer',
            'estimasi_menit' => 'float',
            'estimasi_dari_menit' => 'float',
            'waktu_panen' => 'datetime',
            'dikirim_at' => 'datetime',
            'berangkat_at' => 'datetime',
            'tiba_at' => 'datetime',
            'bongkar_at' => 'datetime',
            'berangkat_lat' => 'float',
            'berangkat_lng' => 'float',
            'tiba_lat' => 'float',
            'tiba_lng' => 'float',
            'jarak_tiba_km' => 'float',
            'umur_jam' => 'float',
            'alb' => 'float',
            'umur_bongkar_jam' => 'float',
            'alb_bongkar' => 'float',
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

    /** Titik asal di peta: GPS HP supir saat Berangkat, atau GPS HP admin saat input. */
    public function titikAsal(): ?array
    {
        if ($this->berangkat_lat !== null && $this->berangkat_lng !== null) {
            return [$this->berangkat_lat, $this->berangkat_lng];
        }

        return $this->asal_lat !== null ? [$this->asal_lat, $this->asal_lng] : null;
    }

    /** Rentang zona service area, misalnya "30–60". */
    public function rentangEstimasi(): string
    {
        return (int) ($this->estimasi_dari_menit ?? 0).'–'.(int) $this->estimasi_menit;
    }

    /** Estimasi titik untuk uji ketepatan = tengah zona. */
    public function estimasiTengah(): float
    {
        return (($this->estimasi_dari_menit ?? 0) + $this->estimasi_menit) / 2;
    }

    /** Perkiraan jam tiba paling lambat = berangkat + batas atas zona. */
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

    /** True jika durasi nyata masuk rentang zona yang diperkirakan. */
    public function dalamRentang(): ?bool
    {
        $d = $this->durasiMenit();

        return $d === null ? null : $d >= ($this->estimasi_dari_menit ?? 0) && $d <= $this->estimasi_menit;
    }

    /** True jika truk sudah tiba di PKS tetapi supir belum mengonfirmasi muatan selesai dibongkar. */
    public function menungguBongkar(): bool
    {
        return $this->status === self::TIBA && $this->bongkar_at === null;
    }

    /** Status mutu akhir: saat bongkar bila sudah dibongkar, selain itu saat tiba. */
    public function statusMutuAkhir(): ?string
    {
        return $this->status_mutu_bongkar ?? $this->status_mutu;
    }

    /**
     * Perkiraan umur, ALB, dan status saat tiba untuk pengiriman yang belum tiba.
     * Truk yang sudah tiba dan menunggu bongkar memakai umur TBS saat ini.
     */
    public function perkiraanMutu(): array
    {
        if ($this->tiba_at) {
            return MutuTbs::nilai(MutuTbs::umurJam($this->waktu_panen, now()), $this->fraksi);
        }

        $mulai = $this->berangkat_at ?? now();

        return MutuTbs::nilai(MutuTbs::umurJam($this->waktu_panen, $mulai) + $this->estimasi_menit / 60, $this->fraksi);
    }
}
