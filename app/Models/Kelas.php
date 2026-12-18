<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $primaryKey = 'id_kelas';

    public $timestamps = false;

    protected $fillable = [
        'nama_kelas',
        'keterangan',
    ];

    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(RiwayatKelasSantri::class, 'id_kelas', 'id_kelas');
    }
}
