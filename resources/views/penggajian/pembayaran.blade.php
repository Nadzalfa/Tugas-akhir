@extends('layouts.app') @section('title','Pembayaran Gaji') @section('content')
<div class="page-title"><h1>Pembayaran Gaji</h1></div>
<div class="card metric" style="margin-bottom14px"><div class="metric-label">Saldo Kas Tersedia</div><div class="metric-value">Rp {{ number_format($saldoKas,0,',','.') }}</div></div>
<form id="bulk-payment" method="POST" action="{{ route('pembayaran-penggajian.bulk') }}">@csrf</form>
<form id="pay-all" method="POST" action="{{ route('pembayaran-penggajian.bulk') }}">@csrf<input type="hidden" name="semua" value="1"></form>
<div class="actions" style="margin-bottom:14px">
    <button class="btn btn-primary" type="submit" form="bulk-payment" onclick="return confirm('Bayar gaji yang dipilih?')">Bayar Pilihan</button>
    <button class="btn btn-success" type="submit" form="pay-all" onclick="return confirm('Bayar semua gaji yang disetujui, termasuk halaman lain?')">Bayar Semua</button>
</div>
<div class="card table-wrap"><table><thead><tr><th><input type="checkbox" id="select-all-approved" aria-label="Pilih semua gaji di halaman ini"></th><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Gaji</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($detail as $item)<tr>
<td><input class="bulk-payment-item" type="checkbox" name="detail_penggajian_ids[]" value="{{ $item->id }}" form="bulk-payment" aria-label="Pilih {{ $item->pegawai->nama }}"></td>
<td>{{ $item->pegawai->nama }}</td><td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td><td class="currency">Rp {{ number_format($item->total_gaji,0,',','.') }}</td><td><span class="badge badge-success">{{ $item->status }}</span></td><td><form method="POST" action="{{ route('pembayaran-penggajian.konfirmasi',$item) }}">@csrf<button class="btn btn-primary" @if($saldoKas<(float)$item->total_gaji) disabled @endif onclick="return confirm('Konfirmasi pembayaran guru ini?')">Bayar Guru Ini</button></form></td></tr>
@empty<tr><td colspan="6" class="empty">Tidak ada gaji yang disetujui</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('select-all-approved');
    const items = Array.from(document.querySelectorAll('.bulk-payment-item'));
    if (selectAll) {
        const updateSelectAll = () => {
            const checked = items.filter(item => item.checked).length;
            selectAll.checked = items.length > 0 && checked === items.length;
            selectAll.indeterminate = checked > 0 && checked < items.length;
        };
        selectAll.addEventListener('change', () => {
            items.forEach(item => { item.checked = selectAll.checked; });
            updateSelectAll();
        });
        items.forEach(item => item.addEventListener('change', updateSelectAll));
    }
});
</script>
@endpush
@endsection
