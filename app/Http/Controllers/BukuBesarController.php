<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\DetailJurnal;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

class BukuBesarController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'akun_id' => ['nullable', 'exists:akun,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);
        $akun = Akun::where('aktif', true)->orderBy('kode')->get();
        $akunDipilih = isset($data['akun_id']) ? Akun::find($data['akun_id']) : null;
        $baris = collect();
        $tanggalDari = ! empty($data['dari']) ? Carbon::parse($data['dari']) : null;
        $tanggalSampai = ! empty($data['sampai']) ? Carbon::parse($data['sampai']) : null;
        $periode = match (true) {
            $tanggalDari && $tanggalSampai && $tanggalDari->isSameMonth($tanggalSampai) => $tanggalDari->locale('id')->translatedFormat('F Y'),
            $tanggalDari && $tanggalSampai => $tanggalDari->format('d/m/Y') . ' - ' . $tanggalSampai->format('d/m/Y'),
            $tanggalDari => 'Mulai ' . $tanggalDari->format('d/m/Y'),
            $tanggalSampai => 'Sampai ' . $tanggalSampai->format('d/m/Y'),
            default => 'Semua Tanggal',
        };

        if ($akunDipilih) {
            $baris = DetailJurnal::with(['jurnal.detail.akun'])
                ->where('akun_id', $akunDipilih->id)
                ->whereHas('jurnal', function ($q) use ($data) {
                    $q->where('status', 'Diposting')
                        ->when(!empty($data['dari']), fn ($q) => $q->whereDate('tanggal', '>=', $data['dari']))
                        ->when(!empty($data['sampai']), fn ($q) => $q->whereDate('tanggal', '<=', $data['sampai']));
                })
                ->get()
                ->sortBy(fn ($item) => $item->jurnal->tanggal->format('Y-m-d') . '-' . str_pad((string) $item->id, 10, '0', STR_PAD_LEFT));
        }

        $saldo = 0;
        $barisSaldo = $baris->map(function ($item) use (&$saldo, $akunDipilih) {
            $perubahan = (float) $item->debit - (float) $item->kredit;
            $saldo += $akunDipilih->posisi_normal === 'debit' ? $perubahan : -$perubahan;
            $item->setAttribute('saldo_berjalan', $saldo);
            $saldoDebitNormal = $akunDipilih->posisi_normal === 'debit' ? $saldo : -$saldo;
            $item->setAttribute('saldo_debit', max($saldoDebitNormal, 0));
            $item->setAttribute('saldo_kredit', max(-$saldoDebitNormal, 0));

            return $item;
        });

        return view('buku-besar.index', [
            'akun' => $akun,
            'akunDipilih' => $akunDipilih,
            'baris' => $barisSaldo,
            'periode' => $periode,
        ]);
    }
}
