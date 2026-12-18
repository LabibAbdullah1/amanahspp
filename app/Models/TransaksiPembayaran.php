<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiPembayaran extends Model
{
    protected $table = 'transaksi_pembayaran';

    protected $primaryKey = 'id_transaksi';

    public const UPDATED_AT = null;

    protected $fillable = [
        'no_kuitansi',
        'id_santri',
        'id_pengguna',
        'tanggal_bayar',
        'total_bayar',
        'metode_bayar',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'total_bayar' => 'decimal:2',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function detailPembayaran(): HasMany
    {
        return $this->hasMany(DetailPembayaranSpp::class, 'id_transaksi', 'id_transaksi');
    }
}
