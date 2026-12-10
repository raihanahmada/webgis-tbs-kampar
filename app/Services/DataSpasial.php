<?php

namespace App\Services;

use RuntimeException;

/** Membaca file GeoJSON hasil ArcMap di public/data. */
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
}
