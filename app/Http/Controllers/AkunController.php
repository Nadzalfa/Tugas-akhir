<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanAkunRequest;
use App\Models\Akun;
use App\Services\LogAktivitasService;

class AkunController extends Controller
{
    public function index() { return view('akun.index', ['akun' => Akun::with('induk')->orderBy('kode')->paginate(50)]); }
    public function create() { return view('akun.create', ['induk' => Akun::where('aktif', true)->orderBy('kode')->get()]); }
    public function store(SimpanAkunRequest $request, LogAktivitasService $log)
    {
        $akun = Akun::create($request->validated());
        $log->catat('MENAMBAH', 'Akun', $akun->id, 'Menambah akun COA ' . $akun->kode);
        return redirect()->route('akun.index')->with('berhasil', 'Akun berhasil disimpan.');
    }
}
