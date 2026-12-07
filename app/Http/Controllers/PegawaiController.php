<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPegawaiRequest;
use App\Models\Pegawai;
use App\Services\LogAktivitasService;
use App\Services\NipPegawaiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PegawaiExport;
use App\Imports\PegawaiImport;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        if (!in_array($statusFilter, ['aktif', 'tidak_aktif'], true)) {
            $statusFilter = '';
        }

        $pegawai = Pegawai::with('komponenGaji')
            ->when($statusFilter === 'aktif', fn ($query) => $query->where('aktif', true)
                ->where(function ($query) {
                    $query->where(function ($query) {
                        $query->whereNull('periode_mulai')->orWhereDate('periode_mulai', '<=', now()->toDateString());
                    })->where(function ($query) {
                        $query->whereNull('periode_selesai')->orWhereDate('periode_selesai', '>=', now()->toDateString());
                    });
                }))
            ->when($statusFilter === 'tidak_aktif', fn ($query) => $query->where(function ($query) {
                $query->where('aktif', false)
                    ->orWhereDate('periode_mulai', '>', now()->toDateString())
                    ->orWhereDate('periode_selesai', '<', now()->toDateString());
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('pegawai.index', compact('pegawai', 'statusFilter'));
    }
    public function create(NipPegawaiService $nipService)
    {
        return view('pegawai.create', [
            'nipsBerikutnya' => $nipService->untukForm(),
            'daftarBank' => $this->bankUntukForm(),
        ]);
    }

    public function store(SimpanPegawaiRequest $request, LogAktivitasService $log, NipPegawaiService $nipService)
    {
        $data = $request->validated();
        $pegawai = Pegawai::create([
            ...$data,
            'nip' => $nipService->berikutnya($data['jabatan']),
        ]);
        $log->catat('MENAMBAH', 'Pegawai', $pegawai->id, 'Menambah pegawai ' . $pegawai->nama);
        return redirect()->route('pegawai.index')->with('berhasil', 'Data pegawai berhasil disimpan.');
    }
    public function show(Pegawai $pegawai) { return view('pegawai.show', ['pegawai' => $pegawai->load('komponenGaji', 'detailPenggajian')]); }
    public function edit(Pegawai $pegawai, NipPegawaiService $nipService)
    {
        return view('pegawai.edit', [
            'pegawai' => $pegawai,
            'nipsBerikutnya' => $nipService->untukForm($pegawai),
            'daftarBank' => $this->bankUntukForm($pegawai),
        ]);
    }

    public function update(SimpanPegawaiRequest $request, Pegawai $pegawai, LogAktivitasService $log, NipPegawaiService $nipService)
    {
        $data = $request->validated();
        if ($data['jabatan'] !== $pegawai->jabatan) {
            $data['nip'] = $nipService->berikutnya($data['jabatan']);
        }
        $pegawai->update($data);
        $log->catat('MEMPERBARUI', 'Pegawai', $pegawai->id, 'Memperbarui pegawai ' . $pegawai->nama);
        return redirect()->route('pegawai.index')->with('berhasil', 'Data pegawai berhasil diperbarui.');
    }
    public function destroy(Pegawai $pegawai, LogAktivitasService $log)
    {
        $pegawai->update(['aktif' => false]);
        $log->catat('MENONAKTIFKAN', 'Pegawai', $pegawai->id, 'Menonaktifkan pegawai ' . $pegawai->nama);
        return back()->with('berhasil', 'Pegawai berhasil dinonaktifkan.');
    }

    public function export()
    {
        return Excel::download(new PegawaiExport(), 'data-pegawai.xlsx');
    }

    public function template()
    {
        return Excel::download(new PegawaiExport(false), 'template-data-pegawai.xlsx');
    }

    public function import(Request $request, NipPegawaiService $nipService)
    {
        $request->validate([
            'file_pegawai' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        DB::transaction(function () use ($request, $nipService) {
            Excel::import(new PegawaiImport($nipService), $request->file('file_pegawai'));
        });

        return redirect()->route('pegawai.index')->with('berhasil', 'Data pegawai berhasil diimpor.');
    }

    private function bankUntukForm(?Pegawai $pegawai = null): array
    {
        $daftarBank = SimpanPegawaiRequest::BANK_OPTIONS;
        if ($pegawai?->nama_bank && ! in_array($pegawai->nama_bank, $daftarBank, true)) {
            $daftarBank[] = $pegawai->nama_bank;
        }
        return $daftarBank;
    }
}
