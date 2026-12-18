<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Santri extends Model
{
    protected $table = 'santri';

    protected $primaryKey = 'id_santri';

    protected $fillable = [
        'nis',
        'nama_lengkap',
        'jenis_kelamin',
        'nama_wali',
        'no_hp_wali',
        'status',
        'tanggal_masuk',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
        ];
    }

    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(RiwayatKelasSantri::class, 'id_santri', 'id_santri');
    }

    public function transaksiPembayaran(): HasMany
    {
        return $this->hasMany(TransaksiPembayaran::class, 'id_santri', 'id_santri');
    }
}
