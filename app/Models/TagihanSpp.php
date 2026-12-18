<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TagihanSpp extends Model
{
    protected $table = 'tagihan_spp';

    protected $primaryKey = 'id_tagihan';

    protected $fillable = [
        'id_riwayat',
        'bulan',
        'tahun',
        'nominal_tagihan',
        'status',
        'tanggal_jatuh_tempo',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal_tagihan' => 'decimal:2',
            'tanggal_jatuh_tempo' => 'date',
        ];
    }

    public function riwayat(): BelongsTo
    {
        return $this->belongsTo(RiwayatKelasSantri::class, 'id_riwayat', 'id_riwayat');
    }

    public function detailPembayaran(): HasOne
    {
        return $this->hasOne(DetailPembayaranSpp::class, 'id_tagihan', 'id_tagihan');
    }
}
