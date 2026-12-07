<?php

namespace App\Services;

use App\Models\KasKeluar;
use App\Models\KasMasuk;
use Illuminate\Database\Eloquent\Builder;

class NomorTransaksiService
{
    public function kasMasukBaru(): string
    {
        return $this->berikutnya(KasMasuk::query(), 'KM');
    }

    public function kasKeluarBaru(): string
    {
        return $this->berikutnya(KasKeluar::query(), 'KK');
    }

    private function berikutnya(Builder $query, string $prefix): string
    {
        $nomorTerakhir = $query
            ->where('nomor_transaksi', 'like', $prefix . '-%')
            ->pluck('nomor_transaksi')
            ->reduce(function (int $terbesar, string $nomor) use ($prefix): int {
                if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/', $nomor, $cocok) !== 1) {
                    return $terbesar;
                }

                return max($terbesar, (int) $cocok[1]);
            }, 0);

        return $prefix . '-' . str_pad((string) ($nomorTerakhir + 1), 6, '0', STR_PAD_LEFT);
    }
}
