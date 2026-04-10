<?php

namespace App\Models;


use App\Models\SuratKeluar;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DisposisiSuratKeluar extends Model
{
    protected $table = 'disposisi_surat_keluar';
    protected $primaryKey = 'id_disposisi';

    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'surat_keluar_id',
        'dari_user_id',
        'ke_user_id',
        'catatan',
        'status',
    ];

    public function suratKeluar()
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_sk');
    }

    public function dariUser()
    {
        return $this->belongsTo(User::class, 'dari_user_id', 'id');
    }

    public function keUser()
    {
        return $this->belongsTo(User::class, 'ke_user_id', 'id');
    }
}