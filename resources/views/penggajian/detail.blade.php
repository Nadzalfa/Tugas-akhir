@extends('layouts.app')
@section('title', 'Rincian Penggajian')
@section('content')
<div class="page-title">
    <h1>Rincian Penggajian</h1>
    <a class="btn btn-secondary" href="{{ route('penggajian.index', request()->query()) }}">Kembali</a>
</div>
@php($badgeClass = $detail->status === 'Dibayarkan' || $detail->status === 'Disetujui' ? 'badge-success' : ($detail->status === 'Ditolak' ? 'badge-danger' : 'badge-warning'))
<div class="card card-pad">
    <table><tbody>
        <tr><th>Nama Pegawai/Guru</th><td>{{ $detail->pegawai->nama }}</td></tr>
        <tr><th>NIP</th><td>{{ $detail->pegawai->nip }}</td></tr>
        <tr><th>Jabatan</th><td>{{ $detail->pegawai->jabatan }}</td></tr>
        <tr><th>Periode</th><td>{{ $detail->periode->bulan }}/{{ $detail->periode->tahun }}</td></tr>
        <tr><th>Total Penghasilan</th><td class="currency">Rp {{ number_format($detail->total_gaji, 0, ',', '.') }}</td></tr>
        <tr><th>Status</th><td><span class="badge {{ $badgeClass }}">{{ $detail->status }}</span></td></tr>
        @if($detail->alasan_penolakan)
            <tr><th>Alasan Penolakan</th><td>{{ $detail->alasan_penolakan }}</td></tr>
        @endif
    </tbody></table>
</div>
<div class="actions" style="margin-top:16px">
    @if($detail->status === 'Ditolak')
        <a class="btn btn-primary" href="{{ route('penggajian.detail.edit', $detail) }}">Perbaiki &amp; Ajukan Ulang</a>
    @elseif($detail->slipGaji)
        <a class="btn btn-primary" href="{{ route('slip-gaji.pdf', $detail->slipGaji) }}" target="_blank">Cetak Slip PDF</a>
    @elseif($detail->status === 'Disetujui')
        <a class="btn btn-secondary" href="{{ route('pembayaran-penggajian.index') }}">Buka Pembayaran Gaji</a>
    @endif
</div>
@endsection
