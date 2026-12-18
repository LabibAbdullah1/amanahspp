<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriTarifSpp extends Model
{
    protected $table = 'kategori_tarif_spp';

    protected $primaryKey = 'id_tarif';

    public $timestamps = false;

    protected $fillable = [
        'nama_tarif',
        'nominal_spp',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'nominal_spp' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(RiwayatKelasSantri::class, 'id_tarif', 'id_tarif');
    }
}
