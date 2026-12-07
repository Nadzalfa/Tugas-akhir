@extends('layouts.app') @section('title','Data Siswa') @section('content')
<div class="page-title"><h1>Data Siswa</h1>@role('Admin Keuangan')<div class="actions"><a class="btn btn-secondary" href="{{ route('siswa.template') }}">Template Excel</a><a class="btn btn-secondary" href="{{ route('siswa.export') }}">Ekspor Excel</a><a class="btn btn-primary" href="{{ route('siswa.create') }}">Tambah Siswa</a></div>@endrole</div>
@role('Admin Keuangan')
<form class="card card-pad" method="POST" action="{{ route('siswa.import') }}" enctype="multipart/form-data" style="margin-bottom:14px">@csrf
    <div class="form-grid"><label class="field">Impor Data Siswa (Excel/CSV)<input type="file" name="file_siswa" accept=".xlsx,.xls,.csv" required><small>Gunakan template. Jenjang hanya SDLB, SMPLB, atau SMALB; kelas SDLB 1-6 dan SMPLB/SMALB 1-3. SPP otomatis: SDLB Rp100.000, SMPLB Rp200.000, SMALB Rp300.000. Format NIS dan nomor telepon sebagai teks.</small></label><div class="field"><span>&nbsp;</span><button class="btn btn-primary">Impor Data</button></div></div>
</form>
@endrole
<form class="filter-bar card card-pad" method="GET">
    <label class="field">Status
        <select name="status">
            <option value="" {{ $statusFilter === '' ? 'selected' : '' }}>Semua</option>
            <option value="aktif" {{ $statusFilter === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="tidak_aktif" {{ $statusFilter === 'tidak_aktif' ? 'selected' : '' }}>Tidak Aktif</option>
        </select>
    </label>
    <button class="btn btn-primary">Filter</button>
</form>
<div class="card table-wrap"><table>
<thead><tr><th>NIS</th><th>Nama</th><th>Jenjang</th><th>Kelas</th><th>SPP/Bulan</th><th>Periode Siswa</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($siswa as $item)
<tr>
<td>{{ $item->nis }}</td>
<td>{{ $item->nama }}</td>
<td>{{ $item->jenjang ?? '-' }}</td>
<td>{{ $item->kelas ?? '-' }}</td>
<td class="currency">{{ $item->nominal_spp ? 'Rp ' . number_format($item->nominal_spp,0,',','.') : '-' }}</td>
<td>{{ $item->periode_mulai?->format('d/m/Y') ?? '-' }} - {{ $item->periode_selesai?->format('d/m/Y') ?? '-' }}</td>
<td>{{ $item->nomor_telepon ?? '-' }}</td>
<td><span class="badge {{ $item->statusMasaAktif()==='Aktif'?'badge-success':'badge-danger' }}">{{ $item->statusMasaAktif() }}</span></td>
<td class="actions"><a class="btn btn-secondary" href="{{ route('siswa.show',$item) }}">Detail</a>@role('Admin Keuangan')<a class="btn btn-secondary" href="{{ route('siswa.edit',$item) }}">Edit</a>@endrole</td>
</tr>
@empty
<tr><td colspan="9" class="empty">Belum ada data siswa</td></tr>
@endforelse
</tbody>
</table></div>
<div class="pagination">{{ $siswa->links() }}</div>
@endsection
