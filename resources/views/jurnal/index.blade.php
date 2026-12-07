@extends('layouts.app')
@section('title','Jurnal Umum')
@section('content')
<form class="filter-bar card card-pad" method="GET"><label class="field">Dari<input type="date" name="dari" value="{{ request('dari') }}"></label><label class="field">Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label><button class="btn btn-primary">Filter</button></form>
@php
    $totalDebit = $jurnal->getCollection()->sum(fn ($item) => $item->detail->sum('debit'));
    $totalKredit = $jurnal->getCollection()->sum(fn ($item) => $item->detail->sum('kredit'));
@endphp
<section class="journal-report">
    <header class="journal-report-heading">
        <p class="journal-institution">SLB MINI BAKTI</p>
        <h1>Jurnal Umum</h1>
        <p class="journal-period">Periode {{ $periode }}</p>
    </header>
    <div class="journal-page-number">Halaman: {{ $jurnal->currentPage() }}</div>
    <div class="journal-report-table-wrap">
        <table class="journal-table">
            <thead><tr><th class="journal-date">Tgl</th><th>Perkiraan</th><th class="journal-ref">Ref.</th><th class="journal-amount">Debet</th><th class="journal-amount">Kredit</th></tr></thead>
            <tbody>
@forelse($jurnal as $item)
    @foreach($item->detail as $index => $baris)
        <tr>
            @if($index === 0)
                <td class="journal-date" rowspan="{{ $item->detail->count() }}">{{ $item->tanggal->format('d/m/Y') }}</td>
            @endif
            <td class="{{ (float) $baris->debit === 0.0 && (float) $baris->kredit > 0 ? 'journal-credit-account' : '' }}"><a href="{{ route('jurnal.show',$item) }}">{{ $baris->akun->nama }}</a></td>
            <td class="journal-ref">{{ $baris->akun->kode }}</td>
            <td class="journal-amount">{{ (float) $baris->debit > 0 ? 'Rp ' . number_format($baris->debit,0,',','.') : '' }}</td>
            <td class="journal-amount">{{ (float) $baris->kredit > 0 ? 'Rp ' . number_format($baris->kredit,0,',','.') : '' }}</td>
        </tr>
    @endforeach
@empty
    <tr><td colspan="5" class="journal-empty">Belum ada jurnal</td></tr>
@endforelse
            <tr class="journal-total">
                <th colspan="3">Jumlah</th>
                <th class="journal-amount">Rp {{ number_format($totalDebit,0,',','.') }}</th>
                <th class="journal-amount">Rp {{ number_format($totalKredit,0,',','.') }}</th>
            </tr>
            </tbody>
        </table>
    </div>
</section>
<div class="pagination">{{ $jurnal->links() }}</div>
@endsection
