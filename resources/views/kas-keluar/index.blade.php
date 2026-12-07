@extends('layouts.app') @section('title', in_array($jenisPengeluaran, ['Biaya Penggajian', ...array_keys(\App\Models\KasKeluar::JENIS_PENGELUARAN)], true) ? $jenisPengeluaran : 'Kas Keluar') @section('content')
@php($judulPengeluaran = in_array($jenisPengeluaran, ['Biaya Penggajian', ...array_keys(\App\Models\KasKeluar::JENIS_PENGELUARAN)], true) ? $jenisPengeluaran : 'Riwayat Kas Keluar')
@php($isPembelianPerlengkapan = $jenisPengeluaran === 'Pembelian Perlengkapan')
@php($isBiayaRenovasi = $jenisPengeluaran === 'Biaya Renovasi')
@php($isPemeliharaanAset = $jenisPengeluaran === 'Biaya Pemeliharaan')
<div class="page-title">
    <h1>{{ $judulPengeluaran }}</h1>
    @role('Admin Keuangan')
        @if($isPembelianPerlengkapan)
            <a class="btn btn-primary" href="{{ route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']) }}">Tambah Pembelian</a>
        @elseif($isBiayaRenovasi)
            <a class="btn btn-primary" href="{{ route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Renovasi']) }}">Tambah Biaya Renovasi</a>
        @elseif($isPemeliharaanAset)
            <a class="btn btn-primary" href="{{ route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']) }}">Tambah Biaya Pemeliharaan</a>
        @endif
    @endrole
</div>
@php($biayaOperasionalMenungguPembayaran = ($isBiayaRenovasi || $isPemeliharaanAset) && auth()->user()->hasRole('Admin Keuangan') ? $kasKeluar->getCollection()->where('status', \App\Models\KasKeluar::STATUS_MENUNGGU_PEMBAYARAN) : collect())
@if($biayaOperasionalMenungguPembayaran->isNotEmpty())
    <div class="card card-pad" style="margin-bottom:16px">
        <h2>{{ $isBiayaRenovasi ? 'Renovasi' : 'Pemeliharaan' }} Menunggu Pembayaran</h2>
        @foreach($biayaOperasionalMenungguPembayaran as $item)
            <div class="actions" style="justify-content:space-between;margin-top:10px">
                <span>{{ $item->nomor_transaksi }} - {{ $item->nama_penerima }} - Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                <a class="btn btn-primary" href="{{ route('kas-keluar.show', $item) }}">Bayar {{ $isBiayaRenovasi ? 'Renovasi' : 'Pemeliharaan' }}</a>
            </div>
        @endforeach
    </div>
@endif
<form class="filter-bar card card-pad" method="GET">
    @if($jenisPengeluaran)
        <input type="hidden" name="jenis_pengeluaran" value="{{ $jenisPengeluaran }}">
    @endif
    <label class="field">Tanggal<input type="date" name="tanggal" value="{{ request('tanggal') }}"></label>
    <button class="btn btn-primary">Filter</button>
</form>

@if($isPembelianPerlengkapan)
    <div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal Pembelian</th><th>Toko/Pemasok</th><th>Rincian Barang</th><th>Harga Satuan</th><th>Total Pembelian</th><th>Metode Pembayaran</th><th>Akun Beban</th><th>Bukti</th><th>Aksi</th></tr></thead><tbody>
    @forelse($kasKeluar as $item)
        @php($akunBeban = $item->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
        @if($item->rincianPembelian->isNotEmpty())
            @foreach($item->rincianPembelian as $rincian)
                <tr>
                    @if($loop->first)
                        <td rowspan="{{ $item->rincianPembelian->count() }}">{{ $item->nomor_transaksi }}</td>
                        <td rowspan="{{ $item->rincianPembelian->count() }}">{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td rowspan="{{ $item->rincianPembelian->count() }}">{{ $item->nama_toko ?? '-' }}</td>
                    @endif
                    <td>{{ $rincian->nama_perlengkapan }} - {{ $rincian->jumlah }} {{ $rincian->satuan }}</td>
                    <td class="currency">Rp {{ number_format($rincian->harga_satuan, 2, ',', '.') }}</td>
                    @if($loop->first)
                        <td class="currency" rowspan="{{ $item->rincianPembelian->count() }}">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                        <td rowspan="{{ $item->rincianPembelian->count() }}">{{ $item->metode_pembayaran }}</td>
                        <td rowspan="{{ $item->rincianPembelian->count() }}">{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : '-' }}</td>
                        <td rowspan="{{ $item->rincianPembelian->count() }}">@if($item->bukti_transaksi)<a href="{{ route('kas-keluar.bukti', $item) }}">Unduh</a>@else-@endif</td>
                        <td rowspan="{{ $item->rincianPembelian->count() }}"><a class="btn btn-secondary" href="{{ route('kas-keluar.show', $item) }}">Detail</a>@if($item->status === \App\Models\KasKeluar::STATUS_DITOLAK)<a class="btn btn-primary" href="{{ route('kas-keluar.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a>@endif</td>
                    @endif
                </tr>
            @endforeach
        @else
            <tr>
                <td>{{ $item->nomor_transaksi }}</td>
                <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                <td>{{ $item->nama_toko ?? '-' }}</td>
                <td>{{ $item->nama_perlengkapan ?? '-' }}@if($item->jumlah) - {{ $item->jumlah }} {{ $item->satuan }}@endif</td>
                <td class="currency">@if($item->harga_satuan)Rp {{ number_format($item->harga_satuan, 2, ',', '.') }}@else-@endif</td>
                <td class="currency">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                <td>{{ $item->metode_pembayaran }}</td>
                <td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : '-' }}</td>
                <td>@if($item->bukti_transaksi)<a href="{{ route('kas-keluar.bukti', $item) }}">Unduh</a>@else-@endif</td>
                <td><a class="btn btn-secondary" href="{{ route('kas-keluar.show', $item) }}">Detail</a>@if($item->status === \App\Models\KasKeluar::STATUS_DITOLAK)<a class="btn btn-primary" href="{{ route('kas-keluar.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a>@endif</td>
            </tr>
        @endif
    @empty<tr><td colspan="10" class="empty">Belum ada riwayat pembelian perlengkapan</td></tr>@endforelse
    </tbody></table></div>
@elseif($isBiayaRenovasi)
    <div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal Renovasi</th><th>Tanggal Pembayaran</th><th>Nama Penerima</th><th>Jenis Renovasi</th><th>Deskripsi Pekerjaan</th><th>Nominal Biaya</th><th>Metode Pembayaran</th><th>Keterangan</th><th>Status</th><th>Bukti Pembayaran</th><th>Aksi</th></tr></thead><tbody>
    @forelse($kasKeluar as $item)
        <tr>
            <td>{{ $item->nomor_transaksi }}</td>
            <td>{{ $item->tanggal_renovasi?->format('d/m/Y') ?? $item->tanggal->format('d/m/Y') }}</td>
            <td>{{ $item->dibayarkan_pada?->format('d/m/Y') ?? ($item->status === \App\Models\KasKeluar::STATUS_DISETUJUI ? $item->tanggal->format('d/m/Y') : '-') }}</td>
            <td>{{ $item->nama_penerima ?? '-' }}</td>
            <td>{{ $item->jenis_renovasi ?? '-' }}</td>
            <td>{{ $item->deskripsi_pekerjaan ?? '-' }}</td>
            <td class="currency">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
            <td>{{ $item->metode_pembayaran ?? '-' }}</td>
            <td>{{ $item->keterangan }}</td>
            <td>{{ $item->status }}@if($item->alasan_penolakan)<div>{{ $item->alasan_penolakan }}</div>@endif</td>
            <td>@if($item->bukti_pembayaran)<a class="btn btn-secondary" href="{{ route('kas-keluar.bukti-pembayaran', $item) }}">Unduh</a>@else-@endif</td>
            <td>
                <a class="btn btn-secondary" href="{{ route('kas-keluar.show', $item) }}">Detail</a>
                @if($item->status === \App\Models\KasKeluar::STATUS_MENUNGGU_PEMBAYARAN && auth()->user()->hasRole('Admin Keuangan'))
                    <a class="btn btn-primary" href="{{ route('kas-keluar.show', $item) }}">Bayar Renovasi</a>
                @endif
                @if($item->status === \App\Models\KasKeluar::STATUS_DITOLAK)
                    <a class="btn btn-primary" href="{{ route('kas-keluar.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a>
                @endif
            </td>
        </tr>
    @empty<tr><td colspan="12" class="empty">Belum ada riwayat biaya renovasi</td></tr>@endforelse
    </tbody></table></div>
@elseif($isPemeliharaanAset)
    <div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal Pemeliharaan</th><th>Tanggal Pembayaran</th><th>Nama Penerima</th><th>Nama Aset</th><th>Jenis Pemeliharaan</th><th>Deskripsi Pemeliharaan</th><th>Nominal Biaya</th><th>Metode Pembayaran</th><th>Keterangan</th><th>Status</th><th>Bukti Pembayaran</th><th>Aksi</th></tr></thead><tbody>
    @forelse($kasKeluar as $item)
        <tr>
            <td>{{ $item->nomor_transaksi }}</td>
            <td>{{ $item->tanggal_pemeliharaan?->format('d/m/Y') ?? $item->tanggal->format('d/m/Y') }}</td>
            <td>{{ $item->dibayarkan_pada?->format('d/m/Y') ?? ($item->status === \App\Models\KasKeluar::STATUS_DISETUJUI ? $item->tanggal->format('d/m/Y') : '-') }}</td>
            <td>{{ $item->nama_penerima ?? '-' }}</td>
            <td>{{ $item->nama_aset ?? '-' }}</td>
            <td>{{ $item->jenis_pemeliharaan ?? '-' }}</td>
            <td>{{ $item->deskripsi_pemeliharaan ?? '-' }}</td>
            <td class="currency">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
            <td>{{ $item->metode_pembayaran ?? '-' }}</td>
            <td>{{ $item->keterangan }}</td>
            <td>{{ $item->status }}@if($item->alasan_penolakan)<div>{{ $item->alasan_penolakan }}</div>@endif</td>
            <td>@if($item->bukti_pembayaran)<a class="btn btn-secondary" href="{{ route('kas-keluar.bukti-pembayaran', $item) }}">Unduh</a>@else-@endif</td>
            <td>
                <a class="btn btn-secondary" href="{{ route('kas-keluar.show', $item) }}">Detail</a>
                @if($item->status === \App\Models\KasKeluar::STATUS_MENUNGGU_PEMBAYARAN && auth()->user()->hasRole('Admin Keuangan'))
                    <a class="btn btn-primary" href="{{ route('kas-keluar.show', $item) }}">Bayar Pemeliharaan</a>
                @endif
                @if($item->status === \App\Models\KasKeluar::STATUS_DITOLAK)
                    <a class="btn btn-primary" href="{{ route('kas-keluar.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a>
                @endif
            </td>
        </tr>
    @empty<tr><td colspan="13" class="empty">Belum ada riwayat biaya pemeliharaan</td></tr>@endforelse
    </tbody></table></div>
@else
    <div class="card table-wrap"><table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Jenis Pengeluaran</th><th>Pegawai/Keterangan</th><th>Periode</th><th>Akun Beban</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($kasKeluar as $item)
        @php($akunBeban = $item->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
        <tr>
            <td>{{ $item->nomor_transaksi }}</td>
            <td>{{ $item->tanggal->format('d/m/Y') }}</td>
            <td>{{ $item->jenis_pengeluaran_label }}</td>
            <td>{{ $item->detailPenggajian?->pegawai?->nama ?? ($item->rincianPembelian->isNotEmpty() ? $item->rincianPembelian->pluck('nama_perlengkapan')->join(', ') . ' - ' . $item->nama_toko : ($item->nama_perlengkapan ? $item->nama_perlengkapan . ' - ' . $item->nama_toko : $item->keterangan)) }}</td>
            <td>{{ $item->periode ? $item->periode->bulan . '/' . $item->periode->tahun : '-' }}</td>
            <td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : '-' }}</td>
            <td class="currency">Rp {{ number_format($item->nominal,0,',','.') }}</td>
            <td>{{ $item->status }}@if($item->alasan_penolakan)<div>{{ $item->alasan_penolakan }}</div>@endif</td>
            <td><a class="btn btn-secondary" href="{{ route('kas-keluar.show',$item) }}">Detail</a>@if($item->status === \App\Models\KasKeluar::STATUS_DITOLAK)<a class="btn btn-primary" href="{{ route('kas-keluar.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a>@endif</td>
        </tr>
    @empty<tr><td colspan="9" class="empty">Belum ada kas keluar</td></tr>@endforelse
    </tbody></table></div>
@endif
<div class="pagination">{{ $kasKeluar->links() }}</div>
@endsection
