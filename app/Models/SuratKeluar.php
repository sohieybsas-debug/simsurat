<?php

namespace App\Models;

use App\Models\DisposisiSuratKeluar;
use App\Models\Lembaga;
use App\Models\SuratKeluarTemplate;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratKeluar extends Model
{
    use HasFactory;

    protected $table = 'surat_keluar';
    /**
     * Primary key tabel.
     */
    protected $primaryKey = 'id_sk';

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
        'surat_template_id',
        'nomor_surat',
        'nomor_urut',
        'nomor_surat_kode',
        'tujuan',
        'tanggal_surat',
        'perihal',
        'file_surat',
        'file_surat_signed',
        'template_data',
        'approved_by_user_id',
        'approved_at',
        'approval_qr_token',
    ];

    protected $casts = [
        'template_data' => 'array',
        'approved_at' => 'datetime',
    ];

    // Relasi
    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id', 'id_lembaga');
    }

    public function disposisi()
    {
        return $this->hasOne(DisposisiSuratKeluar::class, 'surat_keluar_id', 'id_sk');
    }

    public function template()
    {
        return $this->belongsTo(SuratKeluarTemplate::class, 'surat_template_id', 'id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id', 'id');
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

    public function getApprovalVerificationUrlAttribute(): ?string
    {
        if (! $this->approval_qr_token) {
            return null;
        }

        return route('suratKeluar.verify', $this->approval_qr_token);
    }

    public function getPrintableFileNameAttribute(): ?string
    {
        return $this->file_surat_signed ?: $this->file_surat;
    }
}
