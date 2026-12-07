@extends('layouts.app') @section('title','Persetujuan Penggajian') @section('content')
<div class="page-title"><h1>Persetujuan Penggajian</h1></div>
<form id="bulk-approval" method="POST" action="{{ route('persetujuan-penggajian.bulk') }}">@csrf</form>
<form id="approve-all" method="POST" action="{{ route('persetujuan-penggajian.bulk') }}">@csrf<input type="hidden" name="semua" value="1"></form>
<div class="actions" style="margin-bottom:14px">
    <button class="btn btn-success" type="submit" form="bulk-approval" onclick="return confirm('Setujui penggajian yang dipilih?')">Setujui Pilihan</button>
    <button class="btn btn-primary" type="submit" form="approve-all" onclick="return confirm('Setujui semua penggajian yang menunggu, termasuk halaman lain?')">Setujui Semua</button>
</div>
<div class="card table-wrap"><table><thead><tr><th><input type="checkbox" id="select-all-pending" aria-label="Pilih semua penggajian di halaman ini"></th><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Gaji</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($detail as $item)<tr>
<td><input class="bulk-approval-item" type="checkbox" name="detail_penggajian_ids[]" value="{{ $item->id }}" form="bulk-approval" aria-label="Pilih {{ $item->pegawai->nama }}"></td>
<td>{{ $item->pegawai->nama }}</td><td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td><td class="currency">Rp {{ number_format($item->total_gaji,0,',','.') }}</td><td><span class="badge badge-warning">{{ $item->status }}</span></td><td>
<div class="actions"><form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="setujui"><button class="btn btn-success" onclick="return confirm('Setujui gaji pegawai ini?')">Setujui</button></form>
<form method="POST" action="{{ route('persetujuan-penggajian.proses',$item) }}">@csrf<input type="hidden" name="keputusan" value="tolak"><input class="field" name="alasan_penolakan" placeholder="Alasan penolakan" required style="min-width:180px"><button class="btn btn-danger">Tolak</button></form></div>
</td></tr>@empty<tr><td colspan="6" class="empty">Tidak ada penggajian untuk diproses</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $detail->links() }}</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('select-all-pending');
    const items = Array.from(document.querySelectorAll('.bulk-approval-item'));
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
