<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Models\SumberDana;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class KasMasukService
{
    public function __construct(
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log,
        private NomorTransaksiService $nomorTransaksi
    ) {}

    public function simpan(array $data): KasMasuk
    {
        $metodePembayaran = $data['metode_pembayaran'] ?? 'Cash';
        $buktiTransfer = $data['bukti_transfer'] ?? null;
        if (! in_array($metodePembayaran, ['Cash', 'Transfer'], true)) {
            throw new InvalidArgumentException('Metode pembayaran harus Cash atau Transfer.');
        }
        if ($metodePembayaran === 'Transfer' && ! ($buktiTransfer instanceof UploadedFile)) {
            throw new InvalidArgumentException('Bukti transfer wajib dilampirkan.');
        }
        if ($metodePembayaran === 'Cash' && $buktiTransfer instanceof UploadedFile) {
            throw new InvalidArgumentException('Bukti transfer hanya dapat dilampirkan untuk metode Transfer.');
        }
        if ($data['jenis_sumber'] !== 'SPP' && (float) ($data['nominal'] ?? 0) <= 0) {
            throw new InvalidArgumentException('Nominal kas masuk harus lebih besar dari nol.');
        }
        $sumberDana = null;
        if ($data['jenis_sumber'] !== 'SPP') {
            $sumberDana = SumberDana::findOrFail($data['sumber_dana_id']);
            if ($sumberDana->jenis !== $data['jenis_sumber']) {
                throw new InvalidArgumentException('Jenis sumber dana tidak sesuai dengan sumber yang dipilih.');
            }
            if (! $sumberDana->aktif) {
                throw new InvalidArgumentException('Sumber dana yang dipilih tidak aktif.');
            }
        }

        $buktiTransferPath = null;
        try {
            return DB::transaction(function () use ($data, $sumberDana, $metodePembayaran, $buktiTransfer, &$buktiTransferPath) {
                $kas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
                $siswa = null;
                $periodeSpp = null;

                if ($data['jenis_sumber'] === 'SPP') {
                    $siswa = Siswa::whereKey($data['siswa_id'])->lockForUpdate()->firstOrFail();
                    if (! $siswa->dapatBayarSpp()) {
                        throw new InvalidArgumentException('Pembayaran SPP hanya dapat dicatat selama periode aktif siswa dan setelah nominal SPP diatur.');
                    }

                    $periodeSpp = Carbon::parse($data['periode_spp'] ?? $data['tanggal'])->startOfMonth();
                    if ($periodeSpp->lt($siswa->periode_mulai->copy()->startOfMonth())
                        || $periodeSpp->gt($siswa->periode_selesai->copy()->startOfMonth())
                        || $periodeSpp->gt(now()->startOfMonth())) {
                        throw new InvalidArgumentException('Bulan SPP harus berada dalam periode siswa dan tidak boleh di masa depan.');
                    }

                    $sudahDibayarBulanIni = KasMasuk::where('jenis_sumber', 'SPP')
                        ->where('siswa_id', $siswa->id)
                        ->whereDate('periode_spp', $periodeSpp->toDateString())
                        ->whereNull('dibatalkan_pada')
                        ->exists();
                    if ($sudahDibayarBulanIni) {
                        throw new InvalidArgumentException('Pembayaran SPP siswa ini untuk bulan tersebut sudah tercatat.');
                    }
                    $data['nominal'] = (float) $siswa->nominal_spp;
                    $data['keterangan'] = $data['keterangan'] ?? 'SPP '.$periodeSpp->locale('id')->translatedFormat('F Y');
                } else {
                    $duplikat = KasMasuk::where('jenis_sumber', $data['jenis_sumber'])
                        ->where('sumber_dana_id', $data['sumber_dana_id'])
                        ->whereDate('tanggal', $data['tanggal'])
                        ->where('nominal', $data['nominal'])
                        ->where('keterangan', $data['keterangan'] ?? null)
                        ->whereNull('dibatalkan_pada')
                        ->exists();
                    if ($duplikat) {
                        throw new InvalidArgumentException('Transaksi kas masuk yang sama pada tanggal tersebut sudah tercatat.');
                    }
                }

                $kasMasuk = KasMasuk::create([
                    'nomor_transaksi' => $this->nomorTransaksi->kasMasukBaru(),
                    'jenis_sumber' => $data['jenis_sumber'],
                    'jenjang' => $siswa?->jenjang,
                    'periode_spp' => $periodeSpp?->toDateString(),
                    'siswa_id' => $data['jenis_sumber'] === 'SPP' ? $data['siswa_id'] : null,
                    'sumber_dana_id' => $data['jenis_sumber'] === 'SPP' ? null : ($data['sumber_dana_id'] ?? null),
                    'nama_sumber' => $data['jenis_sumber'] === 'SPP' ? null : $sumberDana->nama,
                    'tanggal' => $data['tanggal'],
                    'nominal' => $data['nominal'],
                    'metode_pembayaran' => $metodePembayaran,
                    'keterangan' => $data['keterangan'] ?? null,
                    'dibuat_oleh' => auth()->id(),
                ]);

                $kodePendapatan = match ($data['jenis_sumber']) {
                    'SPP' => '4001',
                    'Dana BOS' => '4002',
                    'Donatur' => '4003',
                };
                $pendapatan = Akun::where('kode', $kodePendapatan)->firstOrFail();
                $this->jurnal->buat(
                    $data['tanggal'],
                    'Kas masuk '.$data['jenis_sumber'].' - '.$kasMasuk->nomor_transaksi,
                    KasMasuk::class,
                    $kasMasuk->id,
                    [
                        ['akun_id' => $kas->id, 'debit' => $data['nominal'], 'kredit' => 0],
                        ['akun_id' => $pendapatan->id, 'debit' => 0, 'kredit' => $data['nominal']],
                    ],
                    auth()->id()
                );
                $this->log->catat('MENAMBAH', 'Kas Masuk', $kasMasuk->id, 'Mencatat kas masuk '.$kasMasuk->nomor_transaksi);

                if ($buktiTransfer instanceof UploadedFile) {
                    $buktiTransferPath = $buktiTransfer->store('bukti-transfer-kas-masuk', 'local');
                    if ($buktiTransferPath === false) {
                        throw new RuntimeException('Bukti transfer gagal disimpan.');
                    }
                    $kasMasuk->update(['bukti_transfer' => $buktiTransferPath]);
                }

                return $kasMasuk;
            });
        } catch (Throwable $exception) {
            if ($buktiTransferPath !== null) {
                Storage::disk('local')->delete($buktiTransferPath);
            }
            throw $exception;
        }
    }
}
