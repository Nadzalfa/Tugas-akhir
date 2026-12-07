@extends('layouts.app') @section('title','Detail Sumber Dana') @section('content')
<div class="page-title"><h1>Detail Sumber Dana</h1><a class="btn btn-secondary" href="{{ route('sumber-dana.index') }}">Kembali</a></div>
<div class="card card-pad"><table><tbody><tr><th>Jenis</th><td>{{ $sumberDana->jenis }}</td></tr><tr><th>Nama</th><td>{{ $sumberDana->nama }}</td></tr><tr><th>Tanggal</th><td>{{ $sumberDana->tanggal?->format('d/m/Y') ?? '-' }}</td></tr><tr><th>Nominal</th><td class="currency">Rp {{ number_format($sumberDana->nominal,0,',','.') }}</td></tr><tr><th>Keterangan</th><td>{{ $sumberDana->keterangan ?? '-' }}</td></tr><tr><th>Status</th><td>{{ $sumberDana->aktif ? 'Aktif' : 'Tidak Aktif' }}</td></tr></tbody></table></div>
<section class="dashboard-section"><div class="section-heading"><span class="section-marker marker-transaksi">Kas Masuk</span><h2>Metode dan Bukti Penerimaan</h2></div>
<div class="card table-wrap"><table><thead><tr><th>Tanggal</th><th>Nominal</th><th>Metode</th><th>Bukti Transfer</th><th>Transaksi</th></tr></thead><tbody>
@forelse($sumberDana->kasMasuk as $kasMasuk)<tr><td>{{ $kasMasuk->tanggal->format('d/m/Y') }}</td><td class="currency">Rp {{ number_format($kasMasuk->nominal,0,',','.') }}</td><td>{{ $kasMasuk->metode_pembayaran }}</td><td>@if($kasMasuk->bukti_transfer)<a class="btn btn-secondary" href="{{ route('kas-masuk.bukti-transfer',$kasMasuk) }}">Unduh Bukti</a>@else-@endif</td><td><a class="btn btn-secondary" href="{{ route('kas-masuk.show',$kasMasuk) }}">Detail</a></td></tr>
@empty<tr><td colspan="5" class="empty">Belum ada kas masuk untuk sumber dana ini.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
