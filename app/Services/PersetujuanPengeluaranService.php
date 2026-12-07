<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasKeluar;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PersetujuanPengeluaranService
{
    public function __construct(
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log,
        private SaldoKasService $saldoKas
    ) {}

    public function proses(KasKeluar $pengeluaran, string $keputusan, ?string $alasanPenolakan): KasKeluar
    {
        return DB::transaction(function () use ($pengeluaran, $keputusan, $alasanPenolakan) {
            $pengeluaran = KasKeluar::whereKey($pengeluaran->id)->lockForUpdate()->firstOrFail();
            if ($pengeluaran->detail_penggajian_id !== null) {
                throw new InvalidArgumentException('Pembayaran gaji diproses melalui persetujuan penggajian.');
            }
            if ($pengeluaran->jenis_pengeluaran === 'Pembelian Perlengkapan') {
                throw new InvalidArgumentException('Pembelian perlengkapan dicatat langsung dan tidak memerlukan persetujuan.');
            }
            if ($pengeluaran->status !== KasKeluar::STATUS_MENUNGGU_PERSETUJUAN) {
                throw new InvalidArgumentException('Pengeluaran ini sudah diproses atau tidak menunggu persetujuan.');
            }
            if ((int) $pengeluaran->dibuat_oleh === (int) auth()->id()) {
                throw new InvalidArgumentException('Pengaju tidak boleh menyetujui pengeluarannya sendiri.');
            }
            if (!in_array($keputusan, ['setujui', 'tolak'], true)) {
                throw new InvalidArgumentException('Keputusan persetujuan tidak valid.');
            }

            $biayaMenungguPembayaran = in_array($pengeluaran->jenis_pengeluaran, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true)
                && $keputusan === 'setujui';

            if ($keputusan === 'setujui' && ! $biayaMenungguPembayaran) {
                $akunKas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
                if ($this->saldoKas->tersedia() < (float) $pengeluaran->nominal) {
                    throw new InvalidArgumentException('Saldo kas tidak mencukupi untuk menyetujui pengeluaran ini.');
                }

                $kodeAkunBeban = KasKeluar::JENIS_PENGELUARAN[$pengeluaran->jenis_pengeluaran] ?? null;
                if ($kodeAkunBeban === null) {
                    throw new InvalidArgumentException('Jenis pengeluaran ini tidak dapat disetujui.');
                }
                $akunBeban = Akun::where('kode', $kodeAkunBeban)->firstOrFail();

                $this->jurnal->buat(
                    $pengeluaran->tanggal->toDateString(),
                    $pengeluaran->jenis_pengeluaran . ' - ' . $pengeluaran->nomor_transaksi,
                    KasKeluar::class,
                    $pengeluaran->id,
                    [
                        ['akun_id' => $akunBeban->id, 'debit' => $pengeluaran->nominal, 'kredit' => 0],
                        ['akun_id' => $akunKas->id, 'debit' => 0, 'kredit' => $pengeluaran->nominal],
                    ],
                    auth()->id()
                );
            }

            $disetujui = $keputusan === 'setujui';
            $pengeluaran->update([
                'status' => $biayaMenungguPembayaran
                    ? KasKeluar::STATUS_MENUNGGU_PEMBAYARAN
                    : ($disetujui ? KasKeluar::STATUS_DISETUJUI : KasKeluar::STATUS_DITOLAK),
                'alasan_penolakan' => $disetujui ? null : $alasanPenolakan,
                'diproses_oleh' => auth()->id(),
                'diproses_pada' => now(),
            ]);

            $aksi = $disetujui ? 'MENYETUJUI' : 'MENOLAK';
            $deskripsi = $disetujui
                ? ($biayaMenungguPembayaran
                    ? 'Menyetujui ' . strtolower($pengeluaran->jenis_pengeluaran) . ' ' . $pengeluaran->nomor_transaksi . ' untuk pembayaran oleh Bendahara'
                    : 'Menyetujui pengeluaran ' . $pengeluaran->nomor_transaksi)
                : 'Menolak pengeluaran ' . $pengeluaran->nomor_transaksi . ': ' . $alasanPenolakan;
            $this->log->catat($aksi, 'Kas Keluar', $pengeluaran->id, $deskripsi);

            return $pengeluaran->fresh(['pembuat', 'pemroses', 'jurnal.detail.akun']);
        });
    }
}
