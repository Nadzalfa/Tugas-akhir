<?php

namespace App\Services;

use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

class SppService
{
    public function riwayat(Siswa $siswa): array
    {
        if (!$siswa->periode_mulai || !$siswa->periode_selesai) {
            return [
                'tagihan' => collect(),
                'tunggakan' => collect(),
                'peringatan' => false,
            ];
        }

        $pembayaran = $siswa->kasMasuk()
            ->where('jenis_sumber', 'SPP')
            ->whereNull('dibatalkan_pada')
            ->get()
            ->keyBy(fn ($item) => ($item->periode_spp ?? $item->tanggal)->format('Y-m'));

        $bulanSekarang = now()->startOfMonth();
        $tagihan = collect();
        $bulan = $siswa->periode_mulai->copy()->startOfMonth();
        $bulanAkhir = $siswa->periode_selesai->copy()->startOfMonth();

        while ($bulan->lte($bulanAkhir)) {
            $key = $bulan->format('Y-m');
            $pembayaranBulanIni = $pembayaran->get($key);
            $status = $pembayaranBulanIni
                ? 'Lunas'
                : ($bulan->lt($bulanSekarang) ? 'Tunggakan' : ($bulan->eq($bulanSekarang) ? 'Belum Dibayar' : 'Belum Jatuh Tempo'));

            $tagihan->push([
                'periode' => $bulan->toDateString(),
                'label' => $this->labelBulan($bulan),
                'status' => $status,
                'pembayaran' => $pembayaranBulanIni,
            ]);

            $bulan->addMonth();
        }

        $tunggakan = $tagihan->where('status', 'Tunggakan')->values();
        $peringatan = now()->gte($siswa->periode_selesai->copy()->subMonthNoOverflow()->startOfDay())
            && $tunggakan->isNotEmpty();

        return compact('tagihan', 'tunggakan', 'peringatan');
    }

    public function bulanBelumDibayar(Siswa $siswa): Collection
    {
        return collect($this->riwayat($siswa)['tagihan'])
            ->whereIn('status', ['Tunggakan', 'Belum Dibayar'])
            ->values();
    }

    private function labelBulan(Carbon $bulan): string
    {
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $namaBulan[$bulan->month] . ' ' . $bulan->year;
    }
}
