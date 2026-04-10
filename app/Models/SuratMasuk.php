<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SuratMasuk extends Model
{
    use HasFactory;

    protected $table = 'surat_masuk';
     /**
     * Primary key tabel.
     */
    protected $primaryKey = 'id_sm';

    /**
     * Primary key auto increment.
     */
    public $incrementing = true;

    /**
     * Tipe data primary key.
     */
    protected $keyType = 'int';

    /**
     * Kolom yang bisa diisi (mass assignment).
     */

    protected $fillable = [
        'lembaga_id',
        'nomor_surat',
        'pengirim',
        'tanggal_surat',
        'tanggal_diterima',
        'pengajuan',
        'laporan',
        'jenis_surat',
        'tanggal_administrasi',
        'nomor_arsip',
        'perihal',
        'file_surat',
    ];

    // Relasi
    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id', 'id_lembaga');
    }

    public function disposisi()
    {
        return $this->hasOne(DisposisiSuratMasuk::class, 'surat_masuk_id', 'id_sm');
    }

    public function getTanggalSuratFormattedAttribute(): ?string
    {
        if (! $this->tanggal_surat) {
            return null;
        }

        return Carbon::parse($this->tanggal_surat)
            ->locale('id')
            ->translatedFormat('d F Y');
    }

    public function getTanggalDiterimaFormattedAttribute(): ?string
    {
        if (! $this->tanggal_diterima) {
            return null;
        }

        return Carbon::parse($this->tanggal_diterima)
            ->locale('id')
            ->translatedFormat('d F Y');
    }

    public function getTanggalAdministrasiFormattedAttribute(): ?string
    {
        if (! $this->tanggal_administrasi) {
            return null;
        }

        return Carbon::parse($this->tanggal_administrasi)
            ->locale('id')
            ->translatedFormat('d F Y');
    }
}
