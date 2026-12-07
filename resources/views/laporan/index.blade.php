@extends('layouts.app') @section('title','Laporan Arus Kas') @section('content')
<div class="page-title"><h1>Laporan Arus Kas</h1><div class="actions"><a class="btn btn-secondary" href="{{ route('laporan-keuangan.excel', $parameterPeriode) }}">Ekspor CSV</a></div></div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Periode Tahun<input type="number" name="tahun" min="1900" max="2100" value="{{ $tahun }}" required></label>
    <button class="btn btn-primary">Tampilkan</button>
    <button class="btn btn-secondary" type="submit" formmethod="GET" formaction="{{ route('laporan-keuangan.pdf') }}">Download PDF</button>
</form>
@include('laporan.arus-kas')
@endsection
