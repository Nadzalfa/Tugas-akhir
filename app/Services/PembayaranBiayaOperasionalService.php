<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasKeluar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PembayaranBiayaOperasionalService
{
    public function __construct(
        private SaldoKasService $saldoKas,
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log
    ) {}

    public function bayar(KasKeluar $pengeluaran, array $data): KasKeluar
    {
        $buktiPath = null;
        try {
            return DB::transaction(function () use ($pengeluaran, $data, &$buktiPath) {
                $pengeluaran = KasKeluar::whereKey($pengeluaran->id)->lockForUpdate()->firstOrFail();
                if (
                    ! in_array($pengeluaran->jenis_pengeluaran, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true)
                    || $pengeluaran->status !== KasKeluar::STATUS_MENUNGGU_PEMBAYARAN
                ) {
                    throw new InvalidArgumentException('Pengeluaran ini belum disetujui untuk dibayar atau sudah dibayar.');
                }

                $akunKas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
                if ($this->saldoKas->tersedia() < (float) $pengeluaran->nominal) {
                    throw new InvalidArgumentException('Saldo kas tidak mencukupi untuk membayar pengeluaran ini.');
                }

                $path = null;
                if (($data['bukti_pembayaran'] ?? null) instanceof UploadedFile) {
                    $direktoriBukti = $pengeluaran->jenis_pengeluaran === 'Biaya Renovasi'
                        ? 'bukti-pembayaran-renovasi'
                        : 'bukti-pembayaran-pemeliharaan';
                    $path = $data['bukti_pembayaran']->store($direktoriBukti, 'local');
                    if ($path === false) {
                        throw new RuntimeException('Bukti pembayaran gagal disimpan.');
                    }
                    $buktiPath = $path;
                }

                $tanggalPembayaran = now();
                $isRenovasi = $pengeluaran->jenis_pengeluaran === 'Biaya Renovasi';
                $isPemeliharaan = $pengeluaran->jenis_pengeluaran === 'Biaya Pemeliharaan';
                $pengeluaran->update([
                    'tanggal_renovasi' => $isRenovasi ? ($pengeluaran->tanggal_renovasi ?? $pengeluaran->tanggal) : $pengeluaran->tanggal_renovasi,
                    'tanggal_pemeliharaan' => $isPemeliharaan ? ($pengeluaran->tanggal_pemeliharaan ?? $pengeluaran->tanggal) : $pengeluaran->tanggal_pemeliharaan,
                    'tanggal' => $tanggalPembayaran->toDateString(),
                    'metode_pembayaran' => $data['metode_pembayaran'],
                    'bukti_pembayaran' => $path,
                    'status' => KasKeluar::STATUS_DISETUJUI,
                    'dibayar_oleh' => auth()->id(),
                    'dibayarkan_pada' => $tanggalPembayaran,
                ]);

                $kodeAkunBeban = KasKeluar::JENIS_PENGELUARAN[$pengeluaran->jenis_pengeluaran];
                $akunBeban = Akun::where('kode', $kodeAkunBeban)->firstOrFail();
                $this->jurnal->buat(
                    $tanggalPembayaran->toDateString(),
                    $pengeluaran->jenis_pengeluaran . ' - ' . $pengeluaran->nomor_transaksi,
                    KasKeluar::class,
                    $pengeluaran->id,
                    [
                        ['akun_id' => $akunBeban->id, 'debit' => $pengeluaran->nominal, 'kredit' => 0],
                        ['akun_id' => $akunKas->id, 'debit' => 0, 'kredit' => $pengeluaran->nominal],
                    ],
                    auth()->id()
                );

                $this->log->catat(
                    'MEMBAYAR',
                    'Kas Keluar',
                    $pengeluaran->id,
                    'Membayar ' . strtolower($pengeluaran->jenis_pengeluaran) . ' ' . $pengeluaran->nomor_transaksi . ' dengan ' . $data['metode_pembayaran']
                );

                return $pengeluaran->fresh(['pembuat', 'pemroses', 'pembayar', 'jurnal.detail.akun']);
            });
        } catch (Throwable $exception) {
            if ($buktiPath !== null) {
                Storage::disk('local')->delete($buktiPath);
            }
            throw $exception;
        }
    }
}
