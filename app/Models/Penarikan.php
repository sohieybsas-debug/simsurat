<?php

namespace App\Models;

use App\Support\IndonesianCurrencyFormatter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Penarikan extends Model
{
    use HasFactory;

    protected $table = 'penarikan';

    protected $fillable = [
        'penarikan',
        'jenis_bank',
        'nominal',
        'terhitung',
        'tanggal',
        'bukti_penarikan',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal' => 'date',
    ];

    public function getTanggalFormattedAttribute(): ?string
    {
        if (! $this->tanggal) {
            return null;
        }

        return mb_strtolower(Carbon::parse($this->tanggal)
            ->locale('id')
            ->translatedFormat('d F Y'), 'UTF-8');
    }

    public function getNominalFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->nominal, 2, ',', '.');
    }

    public function getTerhitungAutoAttribute(): string
    {
        return IndonesianCurrencyFormatter::terbilangFromDecimal($this->nominal ?? 0);
    }

    public function getBuktiPenarikanUrlAttribute(): ?string
    {
        if (! $this->bukti_penarikan) {
            return null;
        }

        return asset('uploads/penarikan_bukti/' . $this->bukti_penarikan);
    }

    public function disposisiPenarikan()
    {
        return $this->hasOne(DisposisiPenarikan::class, 'penarikan_id', 'id');
    }
}
