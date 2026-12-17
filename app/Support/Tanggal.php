<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Format tanggal Indonesia untuk tampilan. Kolom tanggal di tabel peminjaman berupa string (tanpa cast). */
class Tanggal
{
    public static function tampil($nilai, string $format = 'd M Y'): string
    {
        return $nilai ? Carbon::parse($nilai)->locale('id')->translatedFormat($format) : '—';
    }

    public static function waktu($nilai): string
    {
        return self::tampil($nilai, 'd M Y, H:i');
    }
}
