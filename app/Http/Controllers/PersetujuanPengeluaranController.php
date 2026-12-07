<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProsesPersetujuanRequest;
use App\Models\KasKeluar;
use App\Services\PersetujuanPengeluaranService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PersetujuanPengeluaranController extends Controller
{
    public function index(Request $request)
    {
        $jenisPengeluaran = $request->query('jenis_pengeluaran');
        if (!in_array($jenisPengeluaran, array_keys(KasKeluar::JENIS_PENGELUARAN), true)) {
            $jenisPengeluaran = null;
        }
        abort_if($jenisPengeluaran === 'Pembelian Perlengkapan', 404);

        return view('pengeluaran.persetujuan', [
            'jenisPengeluaran' => $jenisPengeluaran,
            'judulPersetujuan' => $jenisPengeluaran
                ? 'Persetujuan ' . $jenisPengeluaran
                : 'Persetujuan Pengeluaran',
            'pengeluaran' => KasKeluar::with('pembuat')
                ->whereNull('detail_penggajian_id')
                ->where('jenis_pengeluaran', '!=', 'Pembelian Perlengkapan')
                ->where('status', KasKeluar::STATUS_MENUNGGU_PERSETUJUAN)
                ->when($jenisPengeluaran, fn ($query) => $query->where('jenis_pengeluaran', $jenisPengeluaran))
                ->latest()
                ->paginate(20),
        ]);
    }

    public function proses(
        ProsesPersetujuanRequest $request,
        KasKeluar $kas_keluar,
        PersetujuanPengeluaranService $service
    ) {
        try {
            $service->proses(
                $kas_keluar,
                $request->validated('keputusan'),
                $request->validated('alasan_penolakan')
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['pengeluaran' => $exception->getMessage()]);
        }

        return back()->with('berhasil', 'Keputusan pengeluaran berhasil disimpan.');
    }
}
