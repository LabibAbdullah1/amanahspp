<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPembayaranSpp extends Model
{
    protected $table = 'detail_pembayaran_spp';

    protected $primaryKey = 'id_detail';

    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'id_tagihan',
        'nominal_dibayar',
    ];

    protected function casts(): array
    {
        return [
            'nominal_dibayar' => 'decimal:2',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiPembayaran::class, 'id_transaksi', 'id_transaksi');
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(TagihanSpp::class, 'id_tagihan', 'id_tagihan');
    }
}
