@extends('layouts.app') @section('title', $judulPersetujuan) @section('content')
<div class="page-title"><h1>{{ $judulPersetujuan }}</h1></div>
<div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>{{ $jenisPengeluaran === 'Biaya Renovasi' ? 'Tanggal Renovasi' : ($jenisPengeluaran === 'Biaya Pemeliharaan' ? 'Tanggal Pemeliharaan' : 'Tanggal') }}</th><th>Jenis Pengeluaran</th><th>Rincian</th><th>Pengaju</th><th>Nominal</th>@if($jenisPengeluaran !== 'Biaya Pemeliharaan')<th>Bukti</th>@endif<th>Aksi</th></tr></thead><tbody>
@forelse($pengeluaran as $item)
    @php($rincian = $item->nama_perlengkapan ? $item->nama_perlengkapan . ' - ' . $item->nama_toko : ($item->nama_penerima ?? $item->keterangan))
    <tr>
        <td><a href="{{ route('kas-keluar.show', $item) }}">{{ $item->nomor_transaksi }}</a></td>
        <td>{{ ($item->tanggal_renovasi ?? $item->tanggal_pemeliharaan ?? $item->tanggal)->format('d/m/Y') }}</td>
        <td>{{ $item->jenis_pengeluaran_label }}</td>
        <td>{{ $rincian }}</td>
        <td>{{ $item->pembuat->name }}</td>
        <td class="currency">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
        @if($jenisPengeluaran !== 'Biaya Pemeliharaan')
            <td>@if($item->bukti_transaksi)<a href="{{ route('kas-keluar.bukti', $item) }}">Unduh</a>@else-@endif</td>
        @endif
        <td>
            <div class="actions">
                <form method="POST" action="{{ route('persetujuan-pengeluaran.proses', $item) }}">@csrf<input type="hidden" name="keputusan" value="setujui"><button class="btn btn-success" onclick="return confirm('{{ $item->jenis_pengeluaran === 'Biaya Renovasi' ? 'Setujui pengajuan biaya renovasi? Bendahara akan membayar setelah disetujui.' : 'Setujui dan catat pengeluaran ini ke kas?' }}')">Setujui</button></form>
                <form method="POST" action="{{ route('persetujuan-pengeluaran.proses', $item) }}">@csrf<input type="hidden" name="keputusan" value="tolak"><input class="field" name="alasan_penolakan" placeholder="Alasan penolakan" required style="min-width:180px"><button class="btn btn-danger">Tolak</button></form>
            </div>
        </td>
    </tr>
@empty<tr><td colspan="{{ $jenisPengeluaran === 'Biaya Pemeliharaan' ? 8 : 9 }}" class="empty">Tidak ada pengeluaran untuk diproses</td></tr>@endforelse</tbody></table></div>
<div class="pagination">{{ $pengeluaran->links() }}</div>
@endsection
