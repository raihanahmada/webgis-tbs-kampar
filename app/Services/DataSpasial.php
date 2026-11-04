<?php

namespace App\Services;

use RuntimeException;

/** Membaca file GeoJSON/CSV hasil ArcMap di public/data. */
class DataSpasial
{
    public static function path(string $file): string
    {
        return rtrim(config('tbs.data_path'), '/\\').DIRECTORY_SEPARATOR.$file;
    }

    public static function geojson(string $file): array
    {
        $isi = @file_get_contents(self::path($file));
        if ($isi === false) {
            throw new RuntimeException("File data {$file} tidak ditemukan di public/data.");
        }

        return json_decode($isi, true, flags: JSON_THROW_ON_ERROR);
    }

    /** Titik RAM mitra: ['nama' => ..., 'kecamatan' => ..., 'lat' => ..., 'lng' => ...]. */
    public static function ram(): array
    {
        static $ram = null;

        if ($ram === null) {
            $f = self::geojson('ram_mitra.geojson')['features'][0];
            [$lng, $lat] = $f['geometry']['coordinates'];
            $ram = $f['properties'] + ['lat' => (float) $lat, 'lng' => (float) $lng];
        }

        return $ram;
    }

    /** Waktu tempuh RAM → PKS: [id_pks => ['waktu_mnt' => float, 'jarak_km' => float]]. */
    public static function waktuTempuh(): array
    {
        $baris = file(self::path('waktu_tempuh_ram_pks.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $kolom = str_getcsv(array_shift($baris));
        $hasil = [];
        foreach ($baris as $b) {
            $r = array_combine($kolom, str_getcsv($b));
            $hasil[$r['id_pks']] = [
                'waktu_mnt' => $r['waktu_mnt'] === '' ? null : (float) $r['waktu_mnt'],
                'jarak_km' => $r['jarak_km'] === '' ? null : (float) $r['jarak_km'],
            ];
        }

        return $hasil;
    }
}
