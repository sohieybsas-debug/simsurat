<?php

namespace Tests\Unit;

use App\Models\Lembaga;
use App\Support\SuratNumberGenerator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SuratNumberGeneratorTest extends TestCase
{
    public function test_it_formats_number_using_lembaga_pattern(): void
    {
        $lembaga = new Lembaga([
            'nama_lembaga' => 'SMA Nahdlatun Nasyiin IV',
            'kode_lembaga' => 'SMANN4',
            'jenjang' => 'Sekolah Menengah Atas (SMA)',
            'nomor_surat_format' => '{nomor_pad}/{kode_lembaga}/{kode_surat}/{bulan_romawi}/{tahun}',
            'nomor_surat_digit' => 4,
        ]);

        $result = SuratNumberGenerator::formatNumber(
            $lembaga,
            Carbon::create(2026, 4, 7),
            12,
            'UND'
        );

        $this->assertSame('0012/SMANN4/UND/IV/2026', $result);
    }

    public function test_it_cleans_empty_segments_when_optional_tokens_are_blank(): void
    {
        $lembaga = new Lembaga([
            'nama_lembaga' => 'MI Nahdlatun Nasyiin IV',
            'kode_lembaga' => null,
            'jenjang' => 'Madrasah Ibtidaiyah (MI)',
            'nomor_surat_format' => '{nomor_pad}/{kode_lembaga}/{kode_surat}/{bulan_romawi}/{tahun}',
            'nomor_surat_digit' => 3,
        ]);

        $result = SuratNumberGenerator::formatNumber(
            $lembaga,
            Carbon::create(2026, 1, 10),
            3,
            null
        );

        $this->assertSame('003/I/2026', $result);
    }

    public function test_it_supports_the_new_default_number_format_shape(): void
    {
        $lembaga = new Lembaga([
            'nama_lembaga' => 'SMA Nahdlatun Nasyiin IV',
            'kode_lembaga' => '04',
            'jenjang' => 'SMA',
            'nomor_surat_format' => SuratNumberGenerator::DEFAULT_FORMAT,
            'nomor_surat_digit' => SuratNumberGenerator::DEFAULT_DIGIT,
        ]);

        $result = SuratNumberGenerator::formatNumber(
            $lembaga,
            Carbon::create(2025, 12, 10),
            274
        );

        $this->assertSame('NJ-I/04/0274/A.I/12.2025', $result);
    }
}
