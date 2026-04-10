<?php

namespace App\Support;

use App\Models\Lembaga;
use App\Models\SuratKeluar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuratNumberGenerator
{
    public const DEFAULT_FORMAT = 'NJ-I/{kode_lembaga}/{nomor_pad}/A.I/{bulan_pad}.{tahun}';
    public const DEFAULT_DIGIT = 4;

    public static function supportedTokens(): array
    {
        return [
            '{nomor}' => 'Nomor urut tanpa padding, contoh 12',
            '{nomor_pad}' => 'Nomor urut dengan padding sesuai pengaturan digit, contoh 012',
            '{kode_lembaga}' => 'Kode singkat lembaga, misalnya SMAN4',
            '{kode_surat}' => 'Kode tambahan per surat, diisi saat membuat surat',
            '{bulan}' => 'Bulan angka tanpa nol, contoh 4',
            '{bulan_pad}' => 'Bulan angka dua digit, contoh 04',
            '{bulan_romawi}' => 'Bulan romawi, contoh IV',
            '{tahun}' => 'Tahun penuh, contoh 2026',
            '{tahun_short}' => 'Tahun pendek, contoh 26',
            '{lembaga}' => 'Nama lembaga',
            '{jenjang}' => 'Jenjang lembaga',
        ];
    }

    public static function preview(Lembaga $lembaga, string|null $tanggalSurat = null, ?string $kodeSurat = null): array
    {
        $date = Carbon::parse($tanggalSurat ?: now()->toDateString());
        $sequence = self::nextSequence($lembaga, $date);

        return [
            'nomor_surat' => self::formatNumber($lembaga, $date, $sequence, $kodeSurat),
            'nomor_urut' => $sequence,
            'format' => self::resolveFormat($lembaga),
            'reset' => self::resolveResetMode($lembaga),
            'digit' => self::resolveDigit($lembaga),
        ];
    }

    public static function generate(Lembaga $lembaga, string|null $tanggalSurat = null, ?string $kodeSurat = null): array
    {
        $date = Carbon::parse($tanggalSurat ?: now()->toDateString());

        DB::table('lembagas')
            ->where('id_lembaga', $lembaga->getKey())
            ->lockForUpdate()
            ->get();

        $sequence = self::nextSequence($lembaga, $date, true);

        return [
            'nomor_surat' => self::formatNumber($lembaga, $date, $sequence, $kodeSurat),
            'nomor_urut' => $sequence,
        ];
    }

    public static function formatNumber(Lembaga $lembaga, Carbon $date, int $sequence, ?string $kodeSurat = null): string
    {
        $rendered = strtr(self::resolveFormat($lembaga), self::tokenMap($lembaga, $date, $sequence, $kodeSurat));
        $rendered = preg_replace('/\s+/', ' ', trim($rendered)) ?? trim($rendered);

        $segments = array_values(array_filter(
            array_map('trim', explode('/', $rendered)),
            fn (string $segment) => $segment !== ''
        ));

        return trim(implode('/', $segments), " \t\n\r\0\x0B-/");
    }

    private static function nextSequence(Lembaga $lembaga, Carbon $date, bool $lockRows = false): int
    {
        $query = SuratKeluar::query()
            ->where('lembaga_id', $lembaga->getKey())
            ->whereNotNull('nomor_urut');

        match (self::resolveResetMode($lembaga)) {
            'monthly' => $query
                ->whereYear('tanggal_surat', $date->year)
                ->whereMonth('tanggal_surat', $date->month),
            'yearly' => $query
                ->whereYear('tanggal_surat', $date->year),
            default => $query,
        };

        if ($lockRows) {
            $query->lockForUpdate();
        }

        return ((int) $query->max('nomor_urut')) + 1;
    }

    private static function tokenMap(Lembaga $lembaga, Carbon $date, int $sequence, ?string $kodeSurat): array
    {
        $digit = self::resolveDigit($lembaga);

        return [
            '{nomor}' => (string) $sequence,
            '{nomor_pad}' => str_pad((string) $sequence, $digit, '0', STR_PAD_LEFT),
            '{kode_lembaga}' => trim((string) ($lembaga->kode_lembaga ?: '')),
            '{kode_surat}' => Str::upper(trim((string) ($kodeSurat ?: ''))),
            '{bulan}' => (string) $date->month,
            '{bulan_pad}' => $date->format('m'),
            '{bulan_romawi}' => self::romanMonth($date->month),
            '{tahun}' => $date->format('Y'),
            '{tahun_short}' => $date->format('y'),
            '{lembaga}' => (string) $lembaga->nama_lembaga,
            '{jenjang}' => (string) $lembaga->jenjang,
        ];
    }

    private static function resolveFormat(Lembaga $lembaga): string
    {
        return trim((string) ($lembaga->nomor_surat_format ?: self::DEFAULT_FORMAT));
    }

    private static function resolveResetMode(Lembaga $lembaga): string
    {
        $mode = strtolower((string) ($lembaga->nomor_surat_reset ?: 'yearly'));

        return in_array($mode, ['never', 'yearly', 'monthly'], true) ? $mode : 'yearly';
    }

    private static function resolveDigit(Lembaga $lembaga): int
    {
        $digit = (int) ($lembaga->nomor_surat_digit ?: self::DEFAULT_DIGIT);

        return max(1, min($digit, 10));
    }

    private static function romanMonth(int $month): string
    {
        return [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ][$month] ?? (string) $month;
    }
}
