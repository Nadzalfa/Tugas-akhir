<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKasMasukRequest;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Models\SumberDana;
use App\Services\KasMasukService;
use App\Services\SppService;
use Illuminate\Support\Facades\Storage;

class KasMasukController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $kasMasuk = KasMasuk::with('siswa')->latest('tanggal')
            ->when($request->filled('jenis_sumber'), fn ($q) => $q->where('jenis_sumber', $request->jenis_sumber))
            ->when($request->filled('jenjang'), fn ($q) => $q->where('jenjang', $request->jenjang))
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('tanggal', $request->tanggal))
            ->paginate(20)->withQueryString();
        return view('kas-masuk.index', compact('kasMasuk'));
    }
    public function create(\Illuminate\Http\Request $request)
    {
        $jenisTerpilih = $request->query('jenis_sumber');
        if (!in_array($jenisTerpilih, ['SPP', 'Dana BOS', 'Donatur'], true)) {
            $jenisTerpilih = 'SPP';
        }

        return view('kas-masuk.create', [
            'siswa' => Siswa::where('aktif', true)->orderBy('nama')->get(['id', 'nis', 'nama', 'jenjang', 'kelas']),
            'sumberDana' => SumberDana::where('aktif', true)->orderBy('jenis')->orderBy('nama')->get(),
            'jenisTerpilih' => $jenisTerpilih,
        ]);
    }

    public function sppInfo(Siswa $siswa, SppService $sppService)
    {
        if (!$siswa->dapatBayarSpp()) {
            return response()->json([
                'message' => 'Siswa tidak dapat membayar SPP: periksa status aktif, periode, dan nominal SPP.',
            ], 422);
        }

        return response()->json([
            'nominal_spp' => (float) $siswa->nominal_spp,
            'tagihan' => $sppService->bulanBelumDibayar($siswa)->map(fn ($item) => [
                'periode' => $item['periode'],
                'label' => $item['label'],
            ])->values(),
        ]);
    }
    public function store(SimpanKasMasukRequest $request, KasMasukService $service)
    {
        try {
            $kasMasuk = $service->simpan($request->validated());
            $route = $kasMasuk->jenis_sumber === 'SPP' ? 'data-spp.index' : 'kas-masuk.index';
            return redirect()->route($route)->with('berhasil', 'Kas masuk ' . $kasMasuk->nomor_transaksi . ' berhasil dicatat.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['nominal' => $e->getMessage()]);
        }
    }
    public function downloadBuktiTransfer(KasMasuk $kas_masuk)
    {
        abort_unless(
            $kas_masuk->bukti_transfer && Storage::disk('local')->exists($kas_masuk->bukti_transfer),
            404
        );

        return Storage::disk('local')->download($kas_masuk->bukti_transfer);
    }
    public function show(KasMasuk $kas_masuk) { return view('kas-masuk.show', ['kasMasuk' => $kas_masuk->load('siswa', 'pembuat')]); }
    public function destroy(KasMasuk $kas_masuk)
    {
        if ($kas_masuk->dibatalkan_pada) {
            return back()->withErrors(['kas_masuk' => 'Transaksi sudah dibatalkan.']);
        }
        $kas_masuk->update(['dibatalkan_pada' => now(), 'dibatalkan_oleh' => auth()->id()]);
        return back()->with('berhasil', 'Kas masuk dibatalkan.');
    }
}
