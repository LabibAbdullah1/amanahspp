<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiwayatKelasSantri extends Model
{
    protected $table = 'riwayat_kelas_santri';

    protected $primaryKey = 'id_riwayat';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_santri',
        'id_kelas',
        'id_tahun_ajaran',
        'id_tarif',
    ];

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'id_tahun_ajaran', 'id_tahun_ajaran');
    }

    public function tarif(): BelongsTo
    {
        return $this->belongsTo(KategoriTarifSpp::class, 'id_tarif', 'id_tarif');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(TagihanSpp::class, 'id_riwayat', 'id_riwayat');
    }
}
