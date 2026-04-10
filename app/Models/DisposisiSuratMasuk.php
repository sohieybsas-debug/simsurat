<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisposisiSuratMasuk extends Model
{
    public const STATUS_DIKIRIM_KE_PIMPINAN_1 = 'dikirim_ke_pimpinan_1';
    public const STATUS_DIKIRIM_KE_PIMPINAN_2 = 'dikirim_ke_pimpinan_2';
    public const STATUS_DISETUJUI_PIMPINAN_2 = 'disetujui_pimpinan_2';
    public const STATUS_DITERUSKAN_KE_PIMPINAN_1 = 'diteruskan_ke_pimpinan_1';
    public const STATUS_DIREVISI_PIMPINAN_2 = 'direvisi_pimpinan_2';
    public const STATUS_DITOLAK_PIMPINAN_2 = 'ditolak_pimpinan_2';
    public const STATUS_DITOLAK_PIMPINAN_1 = 'ditolak_pimpinan_1';
    public const STATUS_DISETUJUI_FINAL = 'disetujui_final';

    protected $table = 'disposisis';
    protected $primaryKey = 'id_disposisi';

    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'surat_masuk_id',
        'dari_user_id',
        'ke_user_id',
        'tujuan_role',
        'catatan',
        'catatan_admin',
        'catatan_pimpinan_2',
        'catatan_pimpinan_1',
        'status',
        'approved_pimpinan_2_by_user_id',
        'approved_pimpinan_2_at',
        'approval_qr_token_pimpinan_2',
        'approved_by_user_id',
        'approved_at',
        'approval_qr_token',
        'file_disposisi_final',
    ];

    protected $casts = [
        'approved_pimpinan_2_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id', 'id_sm');
    }

    public function dariUser()
    {
        return $this->belongsTo(User::class, 'dari_user_id', 'id');
    }

    public function keUser()
    {
        return $this->belongsTo(User::class, 'ke_user_id', 'id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id', 'id');
    }

    public function approvedByPimpinan2()
    {
        return $this->belongsTo(User::class, 'approved_pimpinan_2_by_user_id', 'id');
    }

    public function isPendingPimpinan1(): bool
    {
        return in_array($this->status, [
            static::STATUS_DIKIRIM_KE_PIMPINAN_1,
            static::STATUS_DITERUSKAN_KE_PIMPINAN_1,
        ], true);
    }

    public function isPendingPimpinan2(): bool
    {
        return $this->status === static::STATUS_DIKIRIM_KE_PIMPINAN_2;
    }

    public function isApprovedByPimpinan2(): bool
    {
        return $this->status === static::STATUS_DISETUJUI_PIMPINAN_2;
    }

    public function canBeSubmittedToPimpinan1(): bool
    {
        return in_array($this->status, [
            static::STATUS_DIKIRIM_KE_PIMPINAN_2,
            static::STATUS_DISETUJUI_PIMPINAN_2,
        ], true);
    }

    public function isReturnedToAdmin(): bool
    {
        return in_array($this->status, [
            static::STATUS_DIREVISI_PIMPINAN_2,
            static::STATUS_DITOLAK_PIMPINAN_2,
            static::STATUS_DITOLAK_PIMPINAN_1,
        ], true);
    }

    public function isFinalApproved(): bool
    {
        return $this->status === static::STATUS_DISETUJUI_FINAL;
    }

    public function hasPimpinan2Approval(): bool
    {
        return (bool) ($this->approved_pimpinan_2_by_user_id && $this->approved_pimpinan_2_at && $this->approval_qr_token_pimpinan_2);
    }

    public function hasPimpinan1Approval(): bool
    {
        return (bool) ($this->approved_by_user_id && $this->approved_at && $this->approval_qr_token);
    }

    public function canBeResubmittedBy(User $user): bool
    {
        return $user->isAdmin() && $this->isReturnedToAdmin();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            static::STATUS_DIKIRIM_KE_PIMPINAN_1 => 'Dikirim ke Pimpinan 1',
            static::STATUS_DIKIRIM_KE_PIMPINAN_2 => 'Dikirim ke Pimpinan 2',
            static::STATUS_DISETUJUI_PIMPINAN_2 => 'Disetujui Pimpinan 2',
            static::STATUS_DITERUSKAN_KE_PIMPINAN_1 => 'Diteruskan ke Pimpinan 1',
            static::STATUS_DIREVISI_PIMPINAN_2 => 'Revisi dari Pimpinan 2',
            static::STATUS_DITOLAK_PIMPINAN_2 => 'Ditolak Pimpinan 2',
            static::STATUS_DITOLAK_PIMPINAN_1 => 'Ditolak Pimpinan 1',
            static::STATUS_DISETUJUI_FINAL => 'Disetujui Final',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            static::STATUS_DISETUJUI_FINAL => 'bg-success',
            static::STATUS_DISETUJUI_PIMPINAN_2 => 'bg-primary',
            static::STATUS_DIREVISI_PIMPINAN_2 => 'bg-warning text-dark',
            static::STATUS_DITOLAK_PIMPINAN_2,
            static::STATUS_DITOLAK_PIMPINAN_1 => 'bg-danger',
            static::STATUS_DITERUSKAN_KE_PIMPINAN_1 => 'bg-info text-dark',
            default => 'bg-secondary',
        };
    }

    public function getApprovalVerificationUrlAttribute(): ?string
    {
        return $this->pimpinan_1_approval_verification_url ?: $this->pimpinan_2_approval_verification_url;
    }

    public function getPimpinan1ApprovalVerificationUrlAttribute(): ?string
    {
        if (! $this->approval_qr_token) {
            return null;
        }

        return route('suratMasuk.disposisi.verify', $this->approval_qr_token);
    }

    public function getPimpinan2ApprovalVerificationUrlAttribute(): ?string
    {
        if (! $this->approval_qr_token_pimpinan_2) {
            return null;
        }

        return route('suratMasuk.disposisi.verify', $this->approval_qr_token_pimpinan_2);
    }

    public function getFinalOutputFileUrlAttribute(): ?string
    {
        if (! $this->file_disposisi_final) {
            return null;
        }

        return asset('uploads/' . $this->file_disposisi_final);
    }
}
