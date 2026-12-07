<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RincianPembelianPerlengkapan extends Model
{
    protected $table = 'rincian_pembelian_perlengkapan';

    protected $fillable = ['nama_perlengkapan', 'jumlah', 'satuan', 'harga_satuan'];

    protected function casts(): array
    {
        return ['jumlah' => 'decimal:3', 'harga_satuan' => 'decimal:2'];
    }

    public function kasKeluar(): BelongsTo
    {
        return $this->belongsTo(KasKeluar::class);
    }
}
