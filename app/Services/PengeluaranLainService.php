<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasKeluar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use InvalidArgumentException;
use Throwable;

class PengeluaranLainService
{
    public function __construct(
        private LogAktivitasService $log,
        private SaldoKasService $saldoKas,
        private PencatatanJurnalService $jurnal,
        private NomorTransaksiService $nomorTransaksi
    ) {}

    public function nomorTransaksiBaru(): string
    {
        return $this->nomorTransaksi->kasKeluarBaru();
    }

    public function simpan(array $data): KasKeluar
    {
        $buktiPath = null;
        try {
            return DB::transaction(function () use ($data, &$buktiPath) {
            $isPembelianPerlengkapan = $data['jenis_pengeluaran'] === 'Pembelian Perlengkapan';
            $isBiayaRenovasi = $data['jenis_pengeluaran'] === 'Biaya Renovasi';
            $isPemeliharaanAset = $data['jenis_pengeluaran'] === 'Biaya Pemeliharaan';
            if ($isPembelianPerlengkapan) {
                $data['items'] = $this->rincianDari($data);
                $data['nominal'] = $this->hitungTotalPembelian($data['items']);
                if ($data['nominal'] <= 0 || $data['nominal'] >= 10000000000000) {
                    throw new InvalidArgumentException('Total pembelian berada di luar batas nominal yang dapat dicatat.');
                }
            }
            $itemPertama = $isPembelianPerlengkapan ? $data['items'][0] : [];

            $akunKas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
            $this->pastikanBukanDuplikat($data, $isPembelianPerlengkapan, $isBiayaRenovasi, $isPemeliharaanAset);

            if ($this->saldoKas->tersedia() < (float) $data['nominal']) {
                throw new InvalidArgumentException('Saldo kas tidak mencukupi untuk pengeluaran ini.');
            }

            $perluPersetujuan = ! $isPembelianPerlengkapan;
            $kasKeluar = KasKeluar::create([
                'nomor_transaksi' => $this->nomorTransaksiBaru(),
                'jenis_pengeluaran' => $data['jenis_pengeluaran'],
                'nama_toko' => $isPembelianPerlengkapan ? $data['nama_toko'] : null,
                'nama_perlengkapan' => $isPembelianPerlengkapan ? $itemPertama['nama_perlengkapan'] : null,
                'jumlah' => $isPembelianPerlengkapan ? $itemPertama['jumlah'] : null,
                'satuan' => $isPembelianPerlengkapan ? $itemPertama['satuan'] : null,
                'harga_satuan' => $isPembelianPerlengkapan ? $itemPertama['harga_satuan'] : null,
                'nama_penerima' => ($isBiayaRenovasi || $isPemeliharaanAset) ? $data['nama_penerima'] : null,
                'jenis_renovasi' => $isBiayaRenovasi ? $data['jenis_renovasi'] : null,
                'deskripsi_pekerjaan' => $isBiayaRenovasi ? $data['deskripsi_pekerjaan'] : null,
                'nama_aset' => $isPemeliharaanAset ? $data['nama_aset'] : null,
                'jenis_pemeliharaan' => $isPemeliharaanAset ? $data['jenis_pemeliharaan'] : null,
                'deskripsi_pemeliharaan' => $isPemeliharaanAset ? $data['deskripsi_pemeliharaan'] : null,
                'tanggal' => $data['tanggal'],
                'tanggal_renovasi' => $isBiayaRenovasi
                    ? ($data['tanggal_renovasi'] ?? $data['tanggal'])
                    : null,
                'tanggal_pemeliharaan' => $isPemeliharaanAset
                    ? ($data['tanggal_pemeliharaan'] ?? $data['tanggal'])
                    : null,
                'nominal' => $data['nominal'],
                'metode_pembayaran' => ($isBiayaRenovasi || $isPemeliharaanAset) ? null : ($data['metode_pembayaran'] ?? 'Cash'),
                'keterangan' => $data['keterangan'],
                'dibuat_oleh' => auth()->id(),
                'status' => $perluPersetujuan ? KasKeluar::STATUS_MENUNGGU_PERSETUJUAN : KasKeluar::STATUS_DISETUJUI,
                'diproses_oleh' => $perluPersetujuan ? null : auth()->id(),
                'diproses_pada' => $perluPersetujuan ? null : now(),
            ]);

            if ($isPembelianPerlengkapan) {
                $kasKeluar->rincianPembelian()->createMany($data['items']);
            }

            if (! $isPemeliharaanAset && ($data['bukti_transaksi'] ?? null) instanceof UploadedFile) {
                $path = $data['bukti_transaksi']->store('bukti-kas-keluar', 'local');
                if ($path === false) {
                    throw new RuntimeException('Bukti transaksi gagal disimpan.');
                }
                $buktiPath = $path;
                $kasKeluar->update(['bukti_transaksi' => $path]);
            }

            if ($perluPersetujuan) {
                $this->log->catat(
                    'MENGAJUKAN',
                    'Kas Keluar',
                    $kasKeluar->id,
                    'Mengajukan ' . $data['jenis_pengeluaran'] . ' ' . $kasKeluar->nomor_transaksi . ' untuk persetujuan'
                );
            } else {
                $this->catatJurnalPembelian($kasKeluar, $akunKas);
                $this->log->catat(
                    'MENCATAT',
                    'Kas Keluar',
                    $kasKeluar->id,
                    'Mencatat pembelian perlengkapan ' . $kasKeluar->nomor_transaksi . ' tanpa persetujuan'
                );
            }

            return $kasKeluar;
            });
        } catch (Throwable $exception) {
            if ($buktiPath !== null) {
                Storage::disk('local')->delete($buktiPath);
            }
            throw $exception;
        }
    }

    public function perbaikiDanAjukanUlang(KasKeluar $pengeluaran, array $data): KasKeluar
    {
        $buktiPath = null;
        try {
            return DB::transaction(function () use ($pengeluaran, $data, &$buktiPath) {
            $pengeluaran = KasKeluar::whereKey($pengeluaran->id)->lockForUpdate()->firstOrFail();
            if (
                $pengeluaran->detail_penggajian_id !== null
                || $pengeluaran->status !== KasKeluar::STATUS_DITOLAK
                || (int) $pengeluaran->dibuat_oleh !== (int) auth()->id()
            ) {
                throw new InvalidArgumentException('Hanya pengeluaran milik Anda yang ditolak yang dapat diperbaiki dan diajukan ulang.');
            }
            if ($data['jenis_pengeluaran'] !== $pengeluaran->jenis_pengeluaran) {
                throw new InvalidArgumentException('Jenis pengeluaran tidak dapat diubah saat mengajukan ulang.');
            }

            $isPembelianPerlengkapan = $data['jenis_pengeluaran'] === 'Pembelian Perlengkapan';
            $isBiayaRenovasi = $data['jenis_pengeluaran'] === 'Biaya Renovasi';
            $isPemeliharaanAset = $data['jenis_pengeluaran'] === 'Biaya Pemeliharaan';
            if ($isPembelianPerlengkapan) {
                $data['items'] = $this->rincianDari($data);
                $data['nominal'] = $this->hitungTotalPembelian($data['items']);
                if ($data['nominal'] <= 0 || $data['nominal'] >= 10000000000000) {
                    throw new InvalidArgumentException('Total pembelian berada di luar batas nominal yang dapat dicatat.');
                }
            }
            $itemPertama = $isPembelianPerlengkapan ? $data['items'][0] : [];

            Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
            $this->pastikanBukanDuplikat(
                $data,
                $isPembelianPerlengkapan,
                $isBiayaRenovasi,
                $isPemeliharaanAset,
                $pengeluaran->id
            );
            if ($this->saldoKas->tersedia() < (float) $data['nominal']) {
                throw new InvalidArgumentException('Saldo kas tidak mencukupi untuk mengajukan pengeluaran ini.');
            }

            $pengeluaran->update([
                'jenis_pengeluaran' => $data['jenis_pengeluaran'],
                'nama_toko' => $isPembelianPerlengkapan ? $data['nama_toko'] : null,
                'nama_perlengkapan' => $isPembelianPerlengkapan ? $itemPertama['nama_perlengkapan'] : null,
                'jumlah' => $isPembelianPerlengkapan ? $itemPertama['jumlah'] : null,
                'satuan' => $isPembelianPerlengkapan ? $itemPertama['satuan'] : null,
                'harga_satuan' => $isPembelianPerlengkapan ? $itemPertama['harga_satuan'] : null,
                'nama_penerima' => ($isBiayaRenovasi || $isPemeliharaanAset) ? $data['nama_penerima'] : null,
                'jenis_renovasi' => $isBiayaRenovasi ? $data['jenis_renovasi'] : null,
                'deskripsi_pekerjaan' => $isBiayaRenovasi ? $data['deskripsi_pekerjaan'] : null,
                'nama_aset' => $isPemeliharaanAset ? $data['nama_aset'] : null,
                'jenis_pemeliharaan' => $isPemeliharaanAset ? $data['jenis_pemeliharaan'] : null,
                'deskripsi_pemeliharaan' => $isPemeliharaanAset ? $data['deskripsi_pemeliharaan'] : null,
                'tanggal' => $data['tanggal'],
                'tanggal_renovasi' => $isBiayaRenovasi
                    ? ($data['tanggal_renovasi'] ?? $data['tanggal'])
                    : null,
                'tanggal_pemeliharaan' => $isPemeliharaanAset
                    ? ($data['tanggal_pemeliharaan'] ?? $data['tanggal'])
                    : null,
                'nominal' => $data['nominal'],
                'metode_pembayaran' => ($isBiayaRenovasi || $isPemeliharaanAset) ? null : ($data['metode_pembayaran'] ?? 'Cash'),
                'keterangan' => $data['keterangan'],
                'status' => $isPembelianPerlengkapan ? KasKeluar::STATUS_DISETUJUI : KasKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                'alasan_penolakan' => null,
                'diproses_oleh' => $isPembelianPerlengkapan ? auth()->id() : null,
                'diproses_pada' => $isPembelianPerlengkapan ? now() : null,
                'dibayar_oleh' => null,
                'dibayarkan_pada' => null,
            ]);

            if ($isPembelianPerlengkapan) {
                $pengeluaran->rincianPembelian()->delete();
                $pengeluaran->rincianPembelian()->createMany($data['items']);
            }

            if (! $isPemeliharaanAset && ($data['bukti_transaksi'] ?? null) instanceof UploadedFile) {
                $path = $data['bukti_transaksi']->store('bukti-kas-keluar', 'local');
                if ($path === false) {
                    throw new RuntimeException('Bukti transaksi gagal disimpan.');
                }
                $buktiPath = $path;
                $pengeluaran->update(['bukti_transaksi' => $path]);
            }

            if ($isPembelianPerlengkapan) {
                $akunKas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
                $this->catatJurnalPembelian($pengeluaran, $akunKas);
                $this->log->catat(
                    'MENCATAT',
                    'Kas Keluar',
                    $pengeluaran->id,
                    'Memperbaiki dan mencatat pembelian perlengkapan ' . $pengeluaran->nomor_transaksi . ' tanpa persetujuan'
                );
            } else {
                $this->log->catat(
                    'MENGAJUKAN_ULANG',
                    'Kas Keluar',
                    $pengeluaran->id,
                    'Memperbaiki dan mengajukan ulang ' . $pengeluaran->jenis_pengeluaran . ' ' . $pengeluaran->nomor_transaksi
                );
            }

            return $pengeluaran->fresh(['pembuat', 'pemroses']);
            });
        } catch (Throwable $exception) {
            if ($buktiPath !== null) {
                Storage::disk('local')->delete($buktiPath);
            }
            throw $exception;
        }
    }

    private function catatJurnalPembelian(KasKeluar $pengeluaran, Akun $akunKas): void
    {
        $akunBeban = Akun::where('kode', KasKeluar::JENIS_PENGELUARAN['Pembelian Perlengkapan'])->firstOrFail();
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

    private function pastikanBukanDuplikat(
        array $data,
        bool $isPembelianPerlengkapan,
        bool $isBiayaRenovasi,
        bool $isPemeliharaanAset,
        ?int $kecualiId = null
    ): void {
        $query = KasKeluar::with('rincianPembelian')
            ->whereNull('periode_penggajian_id')
            ->whereNull('detail_penggajian_id')
            ->where('status', '!=', KasKeluar::STATUS_DITOLAK)
            ->where('jenis_pengeluaran', $data['jenis_pengeluaran'])
            ->whereDate('tanggal', $data['tanggal'])
            ->where('nominal', $data['nominal'])
            ->where('keterangan', $data['keterangan'])
            ->when($kecualiId, fn ($query) => $query->where('id', '!=', $kecualiId));

        if ($isPembelianPerlengkapan) {
            $query->where('nama_toko', $data['nama_toko']);
        }

        $query
            ->when($isBiayaRenovasi, function ($query) use ($data) {
                $query->where('nama_penerima', $data['nama_penerima'])
                    ->where('jenis_renovasi', $data['jenis_renovasi'])
                    ->where('deskripsi_pekerjaan', $data['deskripsi_pekerjaan']);
            })
            ->when($isPemeliharaanAset, function ($query) use ($data) {
                $query->where('nama_penerima', $data['nama_penerima'])
                    ->where('nama_aset', $data['nama_aset'])
                    ->where('jenis_pemeliharaan', $data['jenis_pemeliharaan'])
                    ->where('deskripsi_pemeliharaan', $data['deskripsi_pemeliharaan']);
            });

        $kandidat = $query->get();
        $duplikat = $isPembelianPerlengkapan
            ? $kandidat->contains(fn (KasKeluar $pengeluaran) => $this->rincianPembelianSama(
                $pengeluaran,
                $data['items']
            ))
            : $kandidat->isNotEmpty();

        if ($duplikat) {
            throw new InvalidArgumentException('Transaksi kas keluar yang sama pada tanggal tersebut sudah tercatat.');
        }
    }

    private function rincianDari(array $data): array
    {
        $items = $data['items'] ?? [[
            'nama_perlengkapan' => $data['nama_perlengkapan'],
            'jumlah' => $data['jumlah'],
            'satuan' => $data['satuan'],
            'harga_satuan' => $data['harga_satuan'],
        ]];

        return array_map(fn (array $item) => [
            'nama_perlengkapan' => $item['nama_perlengkapan'],
            'jumlah' => $item['jumlah'],
            'satuan' => $item['satuan'],
            'harga_satuan' => $item['harga_satuan'],
        ], $items);
    }

    private function hitungTotalPembelian(array $items): float
    {
        return round(array_sum(array_map(
            fn (array $item) => round((float) $item['jumlah'] * (float) $item['harga_satuan'], 2),
            $items
        )), 2);
    }

    private function rincianPembelianSama(KasKeluar $pengeluaran, array $items): bool
    {
        $rincianTersimpan = $pengeluaran->rincianPembelian->isNotEmpty()
            ? $pengeluaran->rincianPembelian->map(fn ($item) => [
                'nama_perlengkapan' => $item->nama_perlengkapan,
                'jumlah' => $item->jumlah,
                'satuan' => $item->satuan,
                'harga_satuan' => $item->harga_satuan,
            ])->all()
            : [[
                'nama_perlengkapan' => $pengeluaran->nama_perlengkapan,
                'jumlah' => $pengeluaran->jumlah,
                'satuan' => $pengeluaran->satuan,
                'harga_satuan' => $pengeluaran->harga_satuan,
            ]];

        $signature = fn (array $items) => array_map(fn (array $item) => [
            (string) $item['nama_perlengkapan'],
            number_format((float) $item['jumlah'], 3, '.', ''),
            (string) $item['satuan'],
            number_format((float) $item['harga_satuan'], 2, '.', ''),
        ], $items);

        return $signature($rincianTersimpan) === $signature($items);
    }
}
