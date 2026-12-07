<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSumberDanaRequest;
use App\Models\SumberDana;
use App\Services\LogAktivitasService;
use App\Services\KasMasukService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SumberDanaController extends Controller
{
    public function index()
    {
        return view('sumber-dana.index', [
            'sumberDana' => SumberDana::with('kasMasukTerbaru')->orderBy('jenis')->orderBy('nama')->paginate(20),
        ]);
    }

    public function show(SumberDana $sumber_dana)
    {
        return view('sumber-dana.show', ['sumberDana' => $sumber_dana->load(['kasMasuk' => fn ($query) => $query->latest('tanggal')])]);
    }

    public function create()
    {
        return view('sumber-dana.create');
    }

    public function store(SimpanSumberDanaRequest $request, LogAktivitasService $log, KasMasukService $kasMasuk)
    {
        $data = $request->validated();
        $metodePembayaran = $data['metode_pembayaran'] ?? 'Cash';
        $buktiTransfer = $data['bukti_transfer'] ?? null;
        unset($data['metode_pembayaran'], $data['bukti_transfer']);

        $buktiTransferPath = null;
        try {
            DB::transaction(function () use ($data, $metodePembayaran, $buktiTransfer, $log, $kasMasuk, &$buktiTransferPath) {
                $sumberDana = SumberDana::create($data);
                $transaksi = $kasMasuk->simpan([
                    'jenis_sumber' => $sumberDana->jenis,
                    'sumber_dana_id' => $sumberDana->id,
                    'tanggal' => $sumberDana->tanggal->toDateString(),
                    'nominal' => $sumberDana->nominal,
                    'metode_pembayaran' => $metodePembayaran,
                    'bukti_transfer' => $buktiTransfer,
                    'keterangan' => 'Kas masuk otomatis dari master sumber dana ' . $sumberDana->nama,
                ]);
                $buktiTransferPath = $transaksi->bukti_transfer;
                $log->catat('MENAMBAH', 'Sumber Dana', $sumberDana->id, 'Menambah sumber dana ' . $sumberDana->nama);
            });
        } catch (Throwable $exception) {
            if ($buktiTransferPath !== null) {
                Storage::disk('local')->delete($buktiTransferPath);
            }
            throw $exception;
        }

        return redirect()->route('sumber-dana.index')->with('berhasil', 'Sumber dana berhasil disimpan.');
    }

    public function edit(SumberDana $sumber_dana)
    {
        return view('sumber-dana.edit', ['sumberDana' => $sumber_dana]);
    }

    public function update(SimpanSumberDanaRequest $request, SumberDana $sumber_dana, LogAktivitasService $log)
    {
        $sumber_dana->update($request->validated());
        $log->catat('MEMPERBARUI', 'Sumber Dana', $sumber_dana->id, 'Memperbarui sumber dana ' . $sumber_dana->nama);
        return redirect()->route('sumber-dana.index')->with('berhasil', 'Sumber dana berhasil diperbarui.');
    }

    public function destroy(SumberDana $sumber_dana)
    {
        if ($sumber_dana->kasMasuk()->exists()) {
            return back()->withErrors(['sumber_dana' => 'Sumber dana yang sudah digunakan tidak dapat dinonaktifkan atau dihapus.']);
        }
        $sumber_dana->update(['aktif' => false]);
        return back()->with('berhasil', 'Sumber dana dinonaktifkan.');
    }
}
