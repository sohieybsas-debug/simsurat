<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lembaga extends Model
{
    protected $table = 'lembagas';
    protected $primaryKey = 'id_lembaga';
    protected $fillable = [
        'nama_lembaga',
        'kode_lembaga',
        'jenjang',
        'is_active',
        'nomor_surat_format',
        'nomor_surat_reset',
        'nomor_surat_digit',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'lembaga_id', 'id_lembaga');
    }
    
}
