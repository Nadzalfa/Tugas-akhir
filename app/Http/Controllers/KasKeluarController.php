<?php

namespace App\Http\Controllers;

use App\Http\Requests\BayarBiayaOperasionalRequest;
use App\Http\Requests\SimpanPengeluaranRequest;
use App\Models\KasKeluar;
use App\Services\PengeluaranLainService;
use App\Services\PembayaranBiayaOperasionalService;
use App\Services\SaldoKasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class KasKeluarController extends Controller
{
    public function index(Request $request)
    {
        $jenisPengeluaran = $request->query('jenis_pengeluaran');

        $kasKeluar = KasKeluar::with(['periode', 'detailPenggajian.pegawai', 'jurnal.detail.akun', 'rincianPembelian'])
            ->where(function ($query) use ($jenisPengeluaran) {
                $query->where('status', KasKeluar::STATUS_DISETUJUI);
                if ($jenisPengeluaran === 'Pembelian Perlengkapan') {
                    $query->orWhere(function ($query) {
                        $query->where('jenis_pengeluaran', 'Pembelian Perlengkapan')
                            ->where('status', KasKeluar::STATUS_MENUNGGU_PERSETUJUAN);
                    });
                }
                if (auth()->user()->hasRole('Admin Keuangan')) {
                    $query->orWhere(function ($query) {
                        $query->where('status', KasKeluar::STATUS_DITOLAK)
                            ->where('dibuat_oleh', auth()->id())
                            ->whereNull('detail_penggajian_id');
                    });
                    if (in_array($jenisPengeluaran, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true)) {
                        $query->orWhere(function ($query) use ($jenisPengeluaran) {
                            $query->where('jenis_pengeluaran', $jenisPengeluaran)
                                ->where('status', KasKeluar::STATUS_MENUNGGU_PEMBAYARAN);
                        });
                    }
                }
            })
            ->when($jenisPengeluaran === 'Biaya Penggajian', function ($query) {
                $query->where(function ($query) {
                    $query->where('jenis_pengeluaran', 'Biaya Penggajian')
                        ->orWhere(function ($query) {
                            $query->whereNull('jenis_pengeluaran')
                                ->whereNotNull('detail_penggajian_id');
                        });
                });
            })
            ->when(in_array($jenisPengeluaran, array_keys(KasKeluar::JENIS_PENGELUARAN), true), function ($query) use ($jenisPengeluaran) {
                $query->where('jenis_pengeluaran', $jenisPengeluaran);
            })
            ->when($request->filled('tanggal'), fn ($query) => $query->whereDate('tanggal', $request->query('tanggal')))
            ->latest('tanggal')
            ->paginate(20)
            ->withQueryString();

        return view('kas-keluar.index', compact('kasKeluar', 'jenisPengeluaran'));
    }

    public function create(Request $request, SaldoKasService $saldoKas, PengeluaranLainService $pengeluaranLain)
    {
        $jenisPilihan = array_keys(KasKeluar::JENIS_PENGELUARAN);
        $jenisTerpilih = $request->query('jenis_pengeluaran');
        $nomorTransaksi = old('nomor_transaksi');
        if (! $nomorTransaksi || KasKeluar::where('nomor_transaksi', $nomorTransaksi)->exists()) {
            $nomorTransaksi = $pengeluaranLain->nomorTransaksiBaru();
        }

        return view('kas-keluar.create', [
            'jenisPengeluaran' => $jenisPilihan,
            'jenisTerpilih' => in_array($jenisTerpilih, $jenisPilihan, true) ? $jenisTerpilih : '',
            'saldoKas' => $saldoKas->tersedia(),
            'pengeluaran' => null,
            'nomorTransaksi' => $nomorTransaksi,
        ]);
    }

    public function edit(KasKeluar $kas_keluar, SaldoKasService $saldoKas)
    {
        abort_unless(
            $kas_keluar->status === KasKeluar::STATUS_DITOLAK
                && $kas_keluar->detail_penggajian_id === null
                && (int) $kas_keluar->dibuat_oleh === (int) auth()->id(),
            403
        );

        return view('kas-keluar.create', [
            'jenisPengeluaran' => array_keys(KasKeluar::JENIS_PENGELUARAN),
            'jenisTerpilih' => $kas_keluar->jenis_pengeluaran,
            'saldoKas' => $saldoKas->tersedia(),
            'pengeluaran' => $kas_keluar,
            'nomorTransaksi' => $kas_keluar->nomor_transaksi,
        ]);
    }

    public function store(SimpanPengeluaranRequest $request, PengeluaranLainService $service)
    {
        try {
            $kasKeluar = $service->simpan($request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['nominal' => $exception->getMessage()]);
        }

        $pesan = $kasKeluar->jenis_pengeluaran === 'Pembelian Perlengkapan'
            ? 'Pembelian perlengkapan berhasil dicatat.'
            : 'Pengeluaran berhasil diajukan untuk persetujuan Kepala Sekolah.';

        return redirect()->route('kas-keluar.show', $kasKeluar)->with('berhasil', $pesan);
    }

    public function update(
        SimpanPengeluaranRequest $request,
        KasKeluar $kas_keluar,
        PengeluaranLainService $service
    ) {
        try {
            $pengeluaran = $service->perbaikiDanAjukanUlang($kas_keluar, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['pengeluaran' => $exception->getMessage()]);
        }

        $pesan = $pengeluaran->jenis_pengeluaran === 'Pembelian Perlengkapan'
            ? 'Pembelian perlengkapan berhasil diperbaiki dan dicatat.'
            : 'Pengeluaran berhasil diperbaiki dan diajukan ulang kepada Kepala Sekolah.';

        return redirect()->route('kas-keluar.show', $pengeluaran)->with('berhasil', $pesan);
    }

    public function show(KasKeluar $kas_keluar)
    {
        return view('kas-keluar.show', [
            'kasKeluar' => $kas_keluar->load('periode', 'detailPenggajian.pegawai', 'pembuat', 'pemroses', 'pembayar', 'jurnal.detail.akun', 'rincianPembelian'),
        ]);
    }

    public function bayarOperasional(
        BayarBiayaOperasionalRequest $request,
        KasKeluar $kas_keluar,
        PembayaranBiayaOperasionalService $service
    ) {
        try {
            $service->bayar($kas_keluar, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['pembayaran' => $exception->getMessage()]);
        }

        return redirect()->route('kas-keluar.show', $kas_keluar)
            ->with('berhasil', strtolower($kas_keluar->jenis_pengeluaran) . ' berhasil dibayar dan dicatat ke kas keluar.');
    }

    public function downloadBukti(KasKeluar $kas_keluar)
    {
        abort_unless(
            $kas_keluar->bukti_transaksi && Storage::disk('local')->exists($kas_keluar->bukti_transaksi),
            404
        );

        return Storage::disk('local')->download($kas_keluar->bukti_transaksi);
    }

    public function downloadBuktiPembayaran(KasKeluar $kas_keluar)
    {
        abort_unless(
            $kas_keluar->bukti_pembayaran && Storage::disk('local')->exists($kas_keluar->bukti_pembayaran),
            404
        );

        return Storage::disk('local')->download($kas_keluar->bukti_pembayaran);
    }
}
