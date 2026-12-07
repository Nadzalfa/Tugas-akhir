@extends('layouts.app') @section('title','Penggajian') @section('content')
<div class="page-title"><h1>Penggajian</h1><a class="btn btn-primary" href="{{ route('penggajian.create') }}">Generate Gaji</a></div>
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Status Pembayaran
        <select name="status_pembayaran">
            <option value="" {{ $statusPembayaran === '' ? 'selected' : '' }}>Semua</option>
            <option value="sudah_dibayarkan" {{ $statusPembayaran === 'sudah_dibayarkan' ? 'selected' : '' }}>Sudah Dibayarkan</option>
            <option value="belum_dibayarkan" {{ $statusPembayaran === 'belum_dibayarkan' ? 'selected' : '' }}>Belum Dibayarkan</option>
        </select>
    </label>
    <button class="btn btn-primary">Filter</button>
</form>
<div class="card table-wrap"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Penghasilan</th><th>Status</th><th>Rincian</th></tr></thead><tbody>
@forelse($detail as $item)
    @php($badgeClass = $item->status === 'Dibayarkan' || $item->status === 'Disetujui' ? 'badge-success' : ($item->status === 'Ditolak' ? 'badge-danger' : 'badge-warning'))
    <tr>
        <td>{{ $item->pegawai->nama }}</td>
        <td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td>
        <td class="currency">Rp {{ number_format($item->total_gaji,0,',','.') }}</td>
        <td><span class="badge {{ $badgeClass }}">{{ $item->status }}</span></td>
        <td><a class="btn btn-secondary" href="{{ route('penggajian.detail.show', $item) }}">Rincian Penggajian</a></td>
    </tr>
@empty<tr><td colspan="5" class="empty">Belum ada penggajian</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@endsection
