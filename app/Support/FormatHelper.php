<?php

namespace App\Support;

class FormatHelper
{
    private const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function rupiah(int|float|string|null $nominal): string
    {
        $angka = (float) ($nominal ?? 0);

        return 'Rp'.number_format($angka, 0, ',', '.');
    }

    public static function namaBulan(int $bulan): string
    {
        return self::NAMA_BULAN[$bulan] ?? '-';
    }

    public static function daftarBulan(): array
    {
        return self::NAMA_BULAN;
    }

    public static function labelPeran(string $peran): string
    {
        return match ($peran) {
            'admin' => 'Administrator',
            'penerima' => 'Petugas Penerima',
            'bendahara' => 'Bendahara',
            'kepala' => 'Kepala MDA',
            default => ucfirst($peran),
        };
    }

    public static function formatWaNumber(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        return '62'.$digits;
    }
}
