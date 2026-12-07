@extends('layouts.app')
@section('title', 'Buku Besar')
@section('content')
<div class="page-title"><h1>Buku Besar</h1></div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Akun
        <select name="akun_id">
            <option value="">Pilih akun</option>
            @foreach($akun as $item)
                <option value="{{ $item->id }}" {{ request('akun_id') == $item->id ? 'selected' : '' }}>{{ $item->kode }} - {{ $item->nama }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label>
    <label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
    <button class="btn btn-primary">Tampilkan</button>
</form>

<section class="ledger-report">
    <header class="ledger-report-heading">
        <p class="ledger-institution">SLB MINI BAKTI</p>
        <h2>BUKU BESAR{{ $akunDipilih ? ' ' . strtoupper($akunDipilih->nama) : '' }}</h2>
        <p>PERIODE {{ strtoupper($periode) }}</p>
    </header>
    @if($akunDipilih)
        <div class="ledger-account">
            <span>No Akun: {{ $akunDipilih->kode }}</span>
            <span>Nama Akun: {{ $akunDipilih->nama }}</span>
        </div>
    @endif
    <div class="table-wrap">
        <table class="ledger-table">
            <thead>
                <tr>
                    <th rowspan="2">Tanggal</th>
                    <th rowspan="2">Keterangan</th>
                    <th rowspan="2">Ref</th>
                    <th rowspan="2">Debit</th>
                    <th rowspan="2">Kredit</th>
                    <th colspan="2">Saldo</th>
                </tr>
                <tr><th>Debit</th><th>Kredit</th></tr>
            </thead>
            <tbody>
                @forelse($baris as $item)
                    @php
                        $akunLawan = $item->jurnal->detail
                            ->reject(fn ($detail) => $detail->akun_id === $item->akun_id)
                            ->map(fn ($detail) => $detail->akun?->nama)
                            ->filter()
                            ->unique()
                            ->implode(', ');
                    @endphp
                    <tr>
                        <td>{{ $item->jurnal->tanggal->locale('id')->translatedFormat('M-y') }}</td>
                        <td>{{ $akunLawan ?: $item->jurnal->keterangan }}</td>
                        <td>{{ 'JU-' . str_pad((string) $item->jurnal->id, 5, '0', STR_PAD_LEFT) }}</td>
                        <td class="currency">{{ (float) $item->debit > 0 ? 'Rp ' . number_format($item->debit, 0, ',', '.') : '-' }}</td>
                        <td class="currency">{{ (float) $item->kredit > 0 ? 'Rp ' . number_format($item->kredit, 0, ',', '.') : '-' }}</td>
                        <td class="currency">{{ $item->saldo_debit > 0 ? 'Rp ' . number_format($item->saldo_debit, 0, ',', '.') : '-' }}</td>
                        <td class="currency">{{ $item->saldo_kredit > 0 ? 'Rp ' . number_format($item->saldo_kredit, 0, ',', '.') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">{{ $akunDipilih ? 'Belum ada transaksi pada periode ini' : 'Pilih akun untuk menampilkan buku besar' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
