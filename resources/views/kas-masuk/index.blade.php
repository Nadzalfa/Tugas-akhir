@extends('layouts.app') @section('title',request('jenis_sumber')==='SPP'?'Riwayat Pembayaran SPP':'Kas Masuk') @section('content')
<div class="page-title"><h1>{{ request('jenis_sumber')==='SPP'?'Riwayat Pembayaran SPP':'Kas Masuk' }}</h1></div>
<form class="filter-bar card card-pad" method="GET">
<label class="field">Jenis<select name="jenis_sumber"><option value="">Semua</option>@foreach(['SPP','Dana BOS','Donatur'] as $jenis)<option {{ request('jenis_sumber')==$jenis?'selected':'' }}>{{ $jenis }}</option>@endforeach</select></label>
<label class="field">Jenjang<select name="jenjang"><option value="">Semua Jenjang</option>@foreach(['SDLB','SMPLB','SMALB'] as $jenjang)<option value="{{ $jenjang }}" {{ request('jenjang')===$jenjang?'selected':'' }}>{{ $jenjang }}</option>@endforeach</select></label>
<label class="field">Tanggal<input type="date" name="tanggal" value="{{ request('tanggal') }}"></label>
<button class="btn btn-primary">Filter</button>
</form>
<div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Periode SPP</th><th>Jenis</th><th>Sumber</th><th>Jenjang</th><th>Nominal</th><th>Metode Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($kasMasuk as $item)<tr><td>{{ $item->nomor_transaksi }}</td><td>{{ $item->tanggal->format('d/m/Y') }}</td><td>{{ $item->jenis_sumber==='SPP'?($item->periode_spp?->format('m/Y') ?? $item->tanggal->format('m/Y')):'-' }}</td><td>{{ $item->jenis_sumber }}</td><td>{{ $item->jenis_sumber==='SPP'?($item->siswa->nama ?? '-'):$item->nama_sumber }}</td><td>{{ $item->jenjang ?? '-' }}</td><td class="currency">Rp {{ number_format($item->nominal,0,',','.') }}</td><td>{{ $item->metode_pembayaran }}</td><td><span class="badge {{ $item->dibatalkan_pada?'badge-danger':'badge-success' }}">{{ $item->dibatalkan_pada?'Dibatalkan':'Aktif' }}</span></td><td><a class="btn btn-secondary" href="{{ route('kas-masuk.show',$item) }}">Detail</a></td></tr>
@empty<tr><td colspan="10" class="empty">Belum ada kas masuk</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $kasMasuk->links() }}</div>
@endsection
