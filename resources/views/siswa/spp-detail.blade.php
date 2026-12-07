@extends('layouts.app') @section('title','Detail Pembayaran SPP') @section('content')
<div class="page-title">
    <h1>Detail Pembayaran SPP</h1>
    <a class="btn btn-secondary" href="{{ route('data-spp.index') }}">Kembali</a>
</div>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-transaksi">Riwayat Siswa</span><h2>{{ $siswa->nama }} ({{ $siswa->nis }})</h2></div>
    <div class="card card-pad" style="margin-bottom:12px">
        <div class="grid-4">
            <div><div class="metric-label">NIS</div><div style="font-weight:750;margin-top:5px">{{ $siswa->nis }}</div></div>
            <div><div class="metric-label">Jenjang / Kelas</div><div style="font-weight:750;margin-top:5px">{{ $siswa->jenjang ?? '-' }} / {{ $siswa->kelas ?? '-' }}</div></div>
            <div><div class="metric-label">SPP per Bulan</div><div style="font-weight:750;margin-top:5px">{{ $siswa->nominal_spp ? 'Rp ' . number_format($siswa->nominal_spp,0,',','.') : '-' }}</div></div>
            <div><div class="metric-label">Periode Siswa</div><div style="font-weight:750;margin-top:5px">{{ $siswa->periode_mulai?->format('d/m/Y') ?? '-' }} - {{ $siswa->periode_selesai?->format('d/m/Y') ?? '-' }}</div></div>
        </div>
    </div>

    @if($riwayatSpp['peringatan'])
        <div class="card card-pad" style="border-left:4px solid #b64c4c;margin-bottom:12px">
            Masa aktif siswa akan segera berakhir dan masih ada {{ $riwayatSpp['tunggakan']->count() }} bulan tunggakan SPP yang perlu dibayar.
        </div>
    @endif

    <div class="card table-wrap">
        <table>
            <thead><tr><th>Periode SPP</th><th>Status</th><th>Tanggal Bayar</th><th>Nominal</th><th>Metode</th><th>Bukti</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($riwayatSpp['tagihan'] as $tagihan)
                    <tr>
                        <td>{{ $tagihan['label'] }}</td>
                        <td><span class="badge {{ $tagihan['status']==='Lunas'?'badge-success':($tagihan['status']==='Tunggakan'?'badge-danger':'badge-warning') }}">{{ $tagihan['status'] }}</span></td>
                        <td>{{ $tagihan['pembayaran']?->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td class="currency">{{ $tagihan['pembayaran'] ? 'Rp ' . number_format($tagihan['pembayaran']->nominal,0,',','.') : ($siswa->nominal_spp ? 'Rp ' . number_format($siswa->nominal_spp,0,',','.') : '-') }}</td>
                        <td>{{ $tagihan['pembayaran']?->metode_pembayaran ?? '-' }}</td>
                        <td>
                            @if($tagihan['pembayaran']?->bukti_transfer)
                                <a class="btn btn-secondary" href="{{ route('kas-masuk.bukti-transfer', $tagihan['pembayaran']) }}">Unduh</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if(in_array($tagihan['status'], ['Tunggakan','Belum Dibayar'], true) && $siswa->dapatBayarSpp())
                                @role('Admin Keuangan')<a class="btn btn-primary" href="{{ route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => $siswa->id, 'periode_spp' => $tagihan['periode']]) }}">Bayar</a>@endrole
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
                @if($riwayatSpp['tagihan']->isEmpty())<tr><td colspan="7" class="empty">Periode siswa belum diatur atau belum ada periode SPP.</td></tr>@endif
            </tbody>
        </table>
    </div>
</section>
@endsection
