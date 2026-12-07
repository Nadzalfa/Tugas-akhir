<?php

namespace App\Http\Controllers;

use App\Models\DetailPenggajian;
use App\Services\PembayaranPenggajianService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PembayaranPenggajianController extends Controller
{
    public function index(PembayaranPenggajianService $service)
    {
        return view('penggajian.pembayaran', [
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->where('status', 'Disetujui')->latest()->paginate(20),
            'saldoKas' => $service->hitungSaldoKas(),
        ]);
    }

    public function konfirmasi(DetailPenggajian $detail_penggajian, PembayaranPenggajianService $service)
    {
        if (!auth()->user()->hasRole('Admin Keuangan')) abort(403);
        try {
            $service->bayar($detail_penggajian);
            return back()->with('berhasil', 'Pembayaran gaji pegawai berhasil dikonfirmasi.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }
    }

    public function konfirmasiBanyak(Request $request, PembayaranPenggajianService $service)
    {
        if (!auth()->user()->hasRole('Admin Keuangan')) {
            abort(403);
        }

        $semua = $request->boolean('semua');
        $data = $request->validate([
            'semua' => ['nullable', 'boolean'],
            'detail_penggajian_ids' => [$semua ? 'nullable' : 'required', 'array', 'min:1'],
            'detail_penggajian_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        try {
            $jumlah = DB::transaction(function () use ($data, $semua, $service) {
                $query = DetailPenggajian::where('status', 'Disetujui');
                if (!$semua) {
                    $query->whereIn('id', $data['detail_penggajian_ids']);
                }

                $detail = $query->orderBy('id')->lockForUpdate()->get();
                if ($detail->isEmpty() || (!$semua && $detail->count() !== count($data['detail_penggajian_ids']))) {
                    throw new InvalidArgumentException('Gaji yang dipilih sudah berubah atau tidak lagi menunggu pembayaran.');
                }

                $totalPembayaran = (float) $detail->sum('total_gaji');
                if ($service->hitungSaldoKas() < $totalPembayaran) {
                    throw new InvalidArgumentException('Saldo kas tidak mencukupi untuk membayar seluruh gaji yang dipilih.');
                }

                foreach ($detail as $item) {
                    $service->bayar($item);
                }

                return $detail->count();
            });
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['pembayaran' => $exception->getMessage()]);
        }

        return back()->with('berhasil', $jumlah . ' pembayaran gaji berhasil dikonfirmasi.');
    }
}
