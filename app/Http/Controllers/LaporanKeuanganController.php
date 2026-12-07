<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\DetailJurnal;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\PeriodePenggajian;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanKeuanganController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai, $tahun, $periode] = $this->rentangTanggal($request);

        $saldoPerAkun = Akun::with(['detailJurnal' => function ($q) use ($dari, $sampai) {
            $q->whereHas('jurnal', function ($j) use ($dari, $sampai) {
                $j->where('status', 'Diposting')
                    ->whereDate('tanggal', '>=', $dari)
                    ->whereDate('tanggal', '<=', $sampai);
            });
        }])->orderBy('kode')->get()->map(function ($akun) {
            $debit = (float) $akun->detailJurnal->sum('debit');
            $kredit = (float) $akun->detailJurnal->sum('kredit');
            $akun->setAttribute('debit_periode', $debit);
            $akun->setAttribute('kredit_periode', $kredit);
            $akun->setAttribute('saldo_akhir', $akun->posisi_normal === 'debit' ? $debit - $kredit : $kredit - $debit);
            return $akun;
        });

        $kasMasuk = (float) KasMasuk::whereNull('dibatalkan_pada')->whereBetween('tanggal', [$dari, $sampai])->sum('nominal');
        $kasKeluar = (float) KasKeluar::where('status', KasKeluar::STATUS_DISETUJUI)->whereBetween('tanggal', [$dari, $sampai])->sum('nominal');
        $arusKas = $this->rincianArusKas($dari, $sampai);

        return view('laporan.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'tahun' => $tahun,
            'periode' => $periode,
            'parameterPeriode' => $request->hasAny(['dari', 'sampai'])
                ? ['dari' => $dari, 'sampai' => $sampai]
                : ['tahun' => $tahun],
            'saldoPerAkun' => $saldoPerAkun,
            'kasMasuk' => $kasMasuk,
            'kasKeluar' => $kasKeluar,
            'saldoKas' => $kasMasuk - $kasKeluar,
            ...$arusKas,
            'penggajian' => PeriodePenggajian::withCount('detail')->with('kasKeluar')->latest()->limit(12)->get(),
        ]);
    }

    public function cetakPdf(Request $request)
    {
        [$dari, $sampai, $tahun, $periode] = $this->rentangTanggal($request);
        $arusKas = $this->rincianArusKas($dari, $sampai);
        $saldoKas = $arusKas['arusKasBersih'];
        $pdf = Pdf::loadView('laporan.pdf', compact('dari', 'sampai', 'tahun', 'periode', 'saldoKas') + $arusKas);

        return $pdf->download('laporan-arus-kas-' . $dari . '-' . $sampai . '.pdf');
    }

    public function cetakExcel(Request $request)
    {
        [$dari, $sampai] = $this->rentangTanggal($request);
        $namaFile = 'laporan-arus-kas-' . $dari . '-' . $sampai . '.csv';
        $kasMasuk = KasMasuk::whereNull('dibatalkan_pada')->whereBetween('tanggal', [$dari, $sampai])->get();
        $kasKeluar = KasKeluar::with('detailPenggajian')
            ->where('status', KasKeluar::STATUS_DISETUJUI)
            ->whereBetween('tanggal', [$dari, $sampai])
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
        ];
        $callback = function () use ($kasMasuk, $kasKeluar) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Jenis', 'Nomor', 'Tanggal', 'Nominal', 'Keterangan']);
            foreach ($kasMasuk as $item) fputcsv($stream, ['Kas Masuk', $item->nomor_transaksi, $item->tanggal->toDateString(), $item->nominal, $item->keterangan]);
            foreach ($kasKeluar as $item) fputcsv($stream, [$item->jenis_pengeluaran_label, $item->nomor_transaksi, $item->tanggal->toDateString(), $item->nominal, $item->keterangan]);
            fclose($stream);
        };

        return response()->streamDownload($callback, $namaFile, $headers);
    }

    private function rentangTanggal(Request $request): array
    {
        $data = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        if (! empty($data['dari']) || ! empty($data['sampai'])) {
            $dari = $data['dari'] ?? Carbon::parse($data['sampai'])->startOfYear()->toDateString();
            $sampai = $data['sampai'] ?? Carbon::parse($data['dari'])->endOfYear()->toDateString();
        } else {
            $tahun = (int) ($data['tahun'] ?? now()->year);
            $dari = Carbon::create($tahun)->startOfYear()->toDateString();
            $sampai = Carbon::create($tahun)->endOfYear()->toDateString();
        }

        $tanggalDari = Carbon::parse($dari);
        $tanggalSampai = Carbon::parse($sampai);
        $tahun = $tanggalDari->year === $tanggalSampai->year ? $tanggalDari->year : null;
        $periode = $tahun !== null
            && $dari === $tanggalDari->copy()->startOfYear()->toDateString()
            && $sampai === $tanggalSampai->copy()->endOfYear()->toDateString()
            ? 'Tahun ' . $tahun
            : $tanggalDari->format('d/m/Y') . ' - ' . $tanggalSampai->format('d/m/Y');

        return [$dari, $sampai, $tahun, $periode];
    }

    private function rincianArusKas(string $dari, string $sampai): array
    {
        $kasMasuk = KasMasuk::with('sumberDana')
            ->whereNull('dibatalkan_pada')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->get();
        $kasKeluar = KasKeluar::with(['detailPenggajian', 'rincianPembelian'])
            ->where('status', KasKeluar::STATUS_DISETUJUI)
            ->whereBetween('tanggal', [$dari, $sampai])
            ->get();

        $arusKasMasuk = collect([
            [
                'label' => 'Penerimaan Dana BOS',
                'nominal' => (float) $kasMasuk->where('jenis_sumber', 'Dana BOS')->sum('nominal'),
            ],
            [
                'label' => 'Penerimaan SPP',
                'nominal' => (float) $kasMasuk->where('jenis_sumber', 'SPP')->sum('nominal'),
            ],
        ]);
        $donatur = $kasMasuk->where('jenis_sumber', 'Donatur')
            ->groupBy(fn ($transaksi) => preg_replace('/^Donatur\s+/i', '', trim((string) $transaksi->nama_sumber)) ?: 'Lainnya')
            ->map(fn ($transaksi) => (float) $transaksi->sum('nominal'))
            ->sortKeys();
        foreach ($donatur as $nama => $nominal) {
            $arusKasMasuk->push([
                'label' => 'Penerimaan Donatur ' . $nama,
                'nominal' => $nominal,
            ]);
        }

        $penggajian = $kasKeluar->whereNotNull('detail_penggajian_id')
            ->map(fn ($transaksi) => $transaksi->detailPenggajian)
            ->filter();
        $arusKasKeluar = collect();
        foreach ([
            ['gaji_pokok', 'Pembayaran Gaji Guru'],
            ['tunjangan_transportasi', 'Pembayaran Tunjangan Transport'],
            ['tunjangan_bpjs', 'Pembayaran BPJS Guru'],
            ['tunjangan_lain', 'Pembayaran Tunjangan Lainnya'],
        ] as [$kolom, $label]) {
            $nominal = (float) $penggajian->sum($kolom);
            if ($nominal > 0) {
                $arusKasKeluar->push(['label' => $label, 'nominal' => $nominal]);
            }
        }

        $pengeluaranLain = $kasKeluar->whereNull('detail_penggajian_id');
        $pembelian = $pengeluaranLain->where('jenis_pengeluaran', 'Pembelian Perlengkapan');
        $rincianBarang = collect();
        foreach ($pembelian as $transaksi) {
            if ($transaksi->rincianPembelian->isEmpty()) {
                $namaBarang = trim((string) $transaksi->nama_perlengkapan) ?: 'Perlengkapan';
                $rincianBarang->push(['nama' => $namaBarang, 'nominal' => (float) $transaksi->nominal]);

                continue;
            }

            foreach ($transaksi->rincianPembelian as $rincian) {
                $rincianBarang->push([
                    'nama' => trim($rincian->nama_perlengkapan) ?: 'Perlengkapan',
                    'nominal' => (float) $rincian->jumlah * (float) $rincian->harga_satuan,
                ]);
            }
        }
        foreach ($rincianBarang->groupBy('nama') as $nama => $rincian) {
            $arusKasKeluar->push([
                'label' => 'Pembelian ' . $nama,
                'nominal' => (float) $rincian->sum('nominal'),
            ]);
        }

        $renovasi = $pengeluaranLain->where('jenis_pengeluaran', 'Biaya Renovasi');
        foreach ($renovasi->groupBy(fn ($transaksi) => trim((string) $transaksi->jenis_renovasi) ?: 'Ruangan') as $jenis => $transaksi) {
            $label = preg_match('/^renovasi\b/i', $jenis) ? 'Pembayaran ' . $jenis : 'Pembayaran Renovasi ' . $jenis;
            $arusKasKeluar->push([
                'label' => $label,
                'nominal' => (float) $transaksi->sum('nominal'),
            ]);
        }

        $pemeliharaan = $pengeluaranLain->where('jenis_pengeluaran', 'Biaya Pemeliharaan');
        if ($pemeliharaan->isNotEmpty()) {
            $arusKasKeluar->push([
                'label' => 'Pemeliharaan Sarana dan Prasarana',
                'nominal' => (float) $pemeliharaan->sum('nominal'),
            ]);
        }

        return [
            'arusKasMasuk' => $arusKasMasuk,
            'arusKasKeluar' => $arusKasKeluar,
            'jumlahArusKasMasuk' => (float) $kasMasuk->sum('nominal'),
            'jumlahArusKasKeluar' => (float) $kasKeluar->sum('nominal'),
            'arusKasBersih' => (float) $kasMasuk->sum('nominal') - (float) $kasKeluar->sum('nominal'),
        ];
    }
}
