<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProsesPersetujuanRequest;
use App\Models\DetailPenggajian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\LogAktivitasService;
use InvalidArgumentException;

class PersetujuanPenggajianController extends Controller
{
    public function index()
    {
        return view('penggajian.persetujuan', [
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->where('status', 'Menunggu Persetujuan')->latest()->paginate(20),
        ]);
    }

    public function proses(ProsesPersetujuanRequest $request, DetailPenggajian $detail_penggajian, LogAktivitasService $log)
    {
        if (!auth()->user()->hasRole('Pimpinan')) abort(403);
        $detail_penggajian->loadMissing('periode');
        if ((int) $detail_penggajian->periode->dibuat_oleh === (int) auth()->id()) abort(403, 'Pembuat tidak boleh menyetujui penggajian sendiri.');

        return DB::transaction(function () use ($request, $detail_penggajian, $log) {
            $detail = DetailPenggajian::whereKey($detail_penggajian->id)->lockForUpdate()->firstOrFail();
            if ($detail->status !== 'Menunggu Persetujuan') {
                return back()->withErrors(['penggajian' => 'Status gaji pegawai tidak dapat diproses.']);
            }

            $attributes = [
                'status' => $request->keputusan === 'setujui' ? 'Disetujui' : 'Ditolak',
                'diproses_oleh' => auth()->id(),
                'diproses_pada' => now(),
                'alasan_penolakan' => $request->keputusan === 'tolak' ? $request->alasan_penolakan : null,
            ];
            $detail->update($attributes);
            $aksi = $request->keputusan === 'setujui' ? 'MENYETUJUI' : 'MENOLAK';
            $deskripsi = $request->keputusan === 'setujui'
                ? 'Menyetujui gaji pegawai #' . $detail->pegawai_id
                : 'Menolak gaji pegawai #' . $detail->pegawai_id . ': ' . $request->alasan_penolakan;
            $log->catat($aksi, 'Penggajian Pegawai', $detail->id, $deskripsi);
            return back()->with('berhasil', 'Keputusan gaji pegawai berhasil disimpan.');
        });
    }

    public function prosesBanyak(Request $request, LogAktivitasService $log)
    {
        if (!auth()->user()->hasRole('Pimpinan')) {
            abort(403);
        }

        $semua = $request->boolean('semua');
        $data = $request->validate([
            'semua' => ['nullable', 'boolean'],
            'detail_penggajian_ids' => [$semua ? 'nullable' : 'required', 'array', 'min:1'],
            'detail_penggajian_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        try {
            $jumlah = DB::transaction(function () use ($data, $semua, $log) {
                $query = DetailPenggajian::with('periode')
                    ->where('status', 'Menunggu Persetujuan');
                if (!$semua) {
                    $query->whereIn('id', $data['detail_penggajian_ids']);
                }

                $detail = $query->orderBy('id')->lockForUpdate()->get();
                if ($detail->isEmpty() || (!$semua && $detail->count() !== count($data['detail_penggajian_ids']))) {
                    throw new InvalidArgumentException('Penggajian yang dipilih sudah berubah atau tidak lagi menunggu persetujuan.');
                }

                foreach ($detail as $item) {
                    if ((int) $item->periode->dibuat_oleh === (int) auth()->id()) {
                        throw new InvalidArgumentException('Pembuat tidak boleh menyetujui penggajian sendiri.');
                    }
                }

                foreach ($detail as $item) {
                    $item->update([
                        'status' => 'Disetujui',
                        'diproses_oleh' => auth()->id(),
                        'diproses_pada' => now(),
                        'alasan_penolakan' => null,
                    ]);
                    $log->catat('MENYETUJUI', 'Penggajian Pegawai', $item->id, 'Menyetujui gaji pegawai #' . $item->pegawai_id);
                }

                return $detail->count();
            });
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['penggajian' => $exception->getMessage()]);
        }

        return back()->with('berhasil', $jumlah . ' penggajian berhasil disetujui.');
    }
}
