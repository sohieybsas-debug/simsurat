<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratKeluarTemplate extends Model
{
    use HasFactory;

    protected $table = 'surat_keluar_templates';

    protected $fillable = [
        'lembaga_id',
        'nama_template',
        'jenis_surat',
        'deskripsi',
        'file_template',
        'file_extension',
        'fields_schema',
        'qr_pdf_page_mode',
        'qr_pdf_page_number',
        'qr_pdf_x',
        'qr_pdf_y',
        'qr_pdf_width',
        'qr_pdf_height',
        'qr_pdf_page_width',
        'qr_pdf_page_height',
    ];

    protected $casts = [
        'fields_schema' => 'array',
        'qr_pdf_page_number' => 'integer',
        'qr_pdf_x' => 'float',
        'qr_pdf_y' => 'float',
        'qr_pdf_width' => 'float',
        'qr_pdf_height' => 'float',
        'qr_pdf_page_width' => 'float',
        'qr_pdf_page_height' => 'float',
    ];

    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id', 'id_lembaga');
    }

    public function suratKeluar()
    {
        return $this->hasMany(SuratKeluar::class, 'surat_template_id', 'id');
    }

    public function hasPdfQrPlacement(): bool
    {
        return $this->qr_pdf_x !== null
            && $this->qr_pdf_y !== null
            && $this->qr_pdf_width !== null
            && $this->qr_pdf_height !== null;
    }

    public function getQrPdfPlacementSummaryAttribute(): ?string
    {
        if (! $this->hasPdfQrPlacement()) {
            return null;
        }

        $page = match ($this->qr_pdf_page_mode) {
            'first' => 'halaman pertama',
            'custom' => 'halaman ' . ($this->qr_pdf_page_number ?: 1),
            default => 'halaman terakhir',
        };

        return sprintf(
            '%s, X %.1f mm, Y %.1f mm, W %.1f mm, H %.1f mm, halaman %.1f x %.1f mm',
            $page,
            $this->qr_pdf_x,
            $this->qr_pdf_y,
            $this->qr_pdf_width,
            $this->qr_pdf_height,
            $this->qr_pdf_page_width ?: 210,
            $this->qr_pdf_page_height ?: 297
        );
    }
}
