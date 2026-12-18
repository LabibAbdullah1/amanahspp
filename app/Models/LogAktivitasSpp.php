<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitasSpp extends Model
{
    protected $table = 'log_aktivitas_spp';

    protected $primaryKey = 'id_log';

    public $timestamps = false;

    protected $fillable = [
        'tabel_terkait',
        'id_record',
        'aksi',
        'data_lama',
        'data_baru',
        'waktu_log',
        'user_db',
    ];

    protected function casts(): array
    {
        return [
            'waktu_log' => 'datetime',
        ];
    }
}
