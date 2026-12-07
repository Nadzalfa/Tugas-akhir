@extends('layouts.app') @section('title','Data Pegawai') @section('content')
<div class="page-title"><h1>Data Pegawai</h1>@role('Admin Keuangan')<div class="actions"><a class="btn btn-secondary" href="{{ route('pegawai.template') }}">Template Excel</a><a class="btn btn-secondary" href="{{ route('pegawai.export') }}">Ekspor Excel</a><a class="btn btn-primary" href="{{ route('pegawai.create') }}">Tambah Pegawai</a></div>@endrole</div>
@role('Admin Keuangan')
<form class="card card-pad" method="POST" action="{{ route('pegawai.import') }}" enctype="multipart/form-data" style="margin-bottom:14px">@csrf
    <div class="form-grid"><label class="field">Impor Data Pegawai (Excel/CSV)<input type="file" name="file_pegawai" accept=".xlsx,.xls,.csv" required><small>Gunakan template. NIP dibuat otomatis; format nomor telepon dan rekening sebagai teks.</small></label><div class="field"><span>&nbsp;</span><button class="btn btn-primary">Impor Data</button></div></div>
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
<div class="card table-wrap"><table><thead><tr><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Periode Aktif</th><th>Masa Aktif</th><th>Telepon</th><th>Bank/Rekening</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($pegawai as $item)
    @php($statusMasaAktif = $item->statusMasaAktif())
    <tr><td>{{ $item->nip }}</td><td>{{ $item->nama }}</td><td>{{ $item->jabatan }}</td><td>{{ $item->periode_mulai?->format('d/m/Y') ?? '-' }} - {{ $item->periode_selesai?->format('d/m/Y') ?? '-' }}</td><td><span class="badge {{ $statusMasaAktif === 'Aktif' ? 'badge-success' : (in_array($statusMasaAktif, ['Belum Aktif', 'Periode Belum Diatur'], true) ? 'badge-warning' : 'badge-danger') }}">{{ $statusMasaAktif }}</span></td><td>{{ $item->nomor_telepon ?? '-' }}</td><td>{{ $item->nama_bank ?: '-' }} / {{ $item->nomor_rekening ?: '-' }}</td><td><span class="badge {{ $item->aktif?'badge-success':'badge-danger' }}">{{ $item->aktif?'Aktif':'Tidak Aktif' }}</span></td><td class="actions"><a class="btn btn-secondary" href="{{ route('pegawai.show',$item) }}">Detail</a>@role('Admin Keuangan')<a class="btn btn-secondary" href="{{ route('pegawai.edit',$item) }}">Edit</a>@endrole</td></tr>
@empty<tr><td colspan="9" class="empty">Belum ada data pegawai</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $pegawai->links() }}</div>
@endsection
