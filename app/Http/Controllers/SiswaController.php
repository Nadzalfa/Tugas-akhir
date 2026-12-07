<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSiswaRequest;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Exports\SiswaExport;
use App\Imports\SiswaImport;
use App\Services\LogAktivitasService;
use App\Services\SppService;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        if (!in_array($statusFilter, ['aktif', 'tidak_aktif'], true)) {
            $statusFilter = '';
        }

        $siswa = Siswa::query()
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

        return view('siswa.index', compact('siswa', 'statusFilter'));
    }
    public function spp(Request $request)
    {
        $siswa = Siswa::orderBy('nama')->get(['id', 'nis', 'nama']);
        $daftarSiswa = Siswa::query()
            ->when($request->filled('siswa_id'), fn ($query) => $query->whereKey($request->integer('siswa_id')))
            ->when($request->filled('jenjang'), fn ($query) => $query->where('jenjang', $request->jenjang))
            ->orderBy('nama')
            ->paginate(20, ['*'], 'siswa_page')
            ->withQueryString();

        return view('siswa.spp', compact('siswa', 'daftarSiswa'));
    }
    public function sppDetail(Siswa $siswa, SppService $sppService)
    {
        return view('siswa.spp-detail', [
            'siswa' => $siswa,
            'riwayatSpp' => $sppService->riwayat($siswa),
        ]);
    }
    public function create() { return view('siswa.create'); }
    public function store(SimpanSiswaRequest $request, LogAktivitasService $log)
    {
        $siswa = Siswa::create($request->validated());
        $log->catat('MENAMBAH', 'Siswa', $siswa->id, 'Menambah data siswa ' . $siswa->nama);
        return redirect()->route('siswa.index')->with('berhasil', 'Data siswa berhasil disimpan.');
    }
    public function show(Siswa $siswa)
    {
        return view('siswa.show', compact('siswa'));
    }
    public function edit(Siswa $siswa) { return view('siswa.edit', compact('siswa')); }
    public function update(SimpanSiswaRequest $request, Siswa $siswa, LogAktivitasService $log)
    {
        $siswa->update($request->validated());
        $log->catat('MEMPERBARUI', 'Siswa', $siswa->id, 'Memperbarui data siswa ' . $siswa->nama);
        return redirect()->route('siswa.index')->with('berhasil', 'Data siswa berhasil diperbarui.');
    }
    public function destroy(Siswa $siswa, LogAktivitasService $log)
    {
        $siswa->update(['aktif' => false]);
        $log->catat('MENONAKTIFKAN', 'Siswa', $siswa->id, 'Menonaktifkan siswa ' . $siswa->nama);
        return back()->with('berhasil', 'Siswa berhasil dinonaktifkan.');
    }

    public function export()
    {
        return Excel::download(new SiswaExport(), 'data-siswa.xlsx');
    }

    public function template()
    {
        return Excel::download(new SiswaExport(false), 'template-data-siswa.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_siswa' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        DB::transaction(function () use ($request) {
            Excel::import(new SiswaImport(), $request->file('file_siswa'));
        });

        return redirect()->route('siswa.index')->with('berhasil', 'Data siswa berhasil diimpor.');
    }
}
