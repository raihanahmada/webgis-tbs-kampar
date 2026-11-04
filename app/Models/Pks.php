<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'pks', key: 'id_pks', keyType: 'string', incrementing: false)]
#[Fillable(['id_pks', 'nama', 'perusahaan', 'kecamatan', 'lat', 'lng', 'kapasitas', 'waktu_menit', 'jarak_km'])]
class Pks extends Model
{
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'kapasitas' => 'integer',
            'waktu_menit' => 'float',
            'jarak_km' => 'float',
        ];
    }

    /** Nama tampilan: "Sei Garo (Perkebunan Nusantara V)". */
    public function getLabelAttribute(): string
    {
        $nama = ucwords(strtolower($this->nama));
        $perusahaan = $this->perusahaan && $this->perusahaan !== 'UNKNOWN' && $this->perusahaan !== $this->nama
            ? ' ('.ucwords(strtolower($this->perusahaan)).')'
            : '';

        return $nama.$perusahaan;
    }
}
