<?php

namespace App\Services;

use App\Models\Pegawai;

class NipPegawaiService
{
    private const PREFIX_NIP = [
        'Guru' => 'GR',
        'Staf' => 'STF',
        'Kepala Sekolah' => 'KPL',
    ];

    private array $nomorBerikutnya = [];

    public function berikutnya(string $jabatan): string
    {
        $prefix = self::PREFIX_NIP[$jabatan];
        if (! isset($this->nomorBerikutnya[$jabatan])) {
            $nomorTerakhir = Pegawai::query()
                ->where('nip', 'like', $prefix . '-%')
                ->pluck('nip')
                ->map(static function (string $nip) use ($prefix): ?int {
                    $pola = '/^' . preg_quote($prefix, '/') . '-(\d+)$/';

                    return preg_match($pola, $nip, $cocok) === 1 ? (int) $cocok[1] : null;
                })
                ->filter(static fn (?int $nomor): bool => $nomor !== null)
                ->max() ?? 0;
            $this->nomorBerikutnya[$jabatan] = $nomorTerakhir + 1;
        }

        $nomor = $this->nomorBerikutnya[$jabatan]++;

        return $prefix . '-' . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
    }

    public function untukForm(?Pegawai $pegawai = null): array
    {
        $nips = [];
        foreach (self::PREFIX_NIP as $jabatan => $prefix) {
            $nips[$jabatan] = $pegawai?->jabatan === $jabatan
                ? $pegawai->nip
                : $this->berikutnya($jabatan);
        }

        return $nips;
    }
}
