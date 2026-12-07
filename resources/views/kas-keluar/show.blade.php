@extends('layouts.app') @section('title','Detail Kas Keluar') @section('content')
<div class="page-title">
    <h1>{{ $kasKeluar->nomor_transaksi }}</h1>
    <div class="actions">
        @role('Admin Keuangan')
            @if($kasKeluar->status === \App\Models\KasKeluar::STATUS_DITOLAK && (int) $kasKeluar->dibuat_oleh === (int) auth()->id())
                <a class="btn btn-primary" href="{{ route('kas-keluar.edit', $kasKeluar) }}">Perbaiki &amp; Ajukan Ulang</a>
            @endif
        @endrole
        <a class="btn btn-secondary" href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => $kasKeluar->jenis_pengeluaran]) }}">Kembali</a>
    </div>
</div>
@php($akunBeban = $kasKeluar->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
<div class="card card-pad"><table><tbody>
    <tr><th>{{ $kasKeluar->jenis_pengeluaran === 'Biaya Renovasi' ? 'Tanggal Renovasi' : ($kasKeluar->jenis_pengeluaran === 'Biaya Pemeliharaan' ? 'Tanggal Pemeliharaan' : 'Tanggal') }}</th><td>{{ $kasKeluar->jenis_pengeluaran === 'Biaya Renovasi' ? ($kasKeluar->tanggal_renovasi?->format('d/m/Y') ?? $kasKeluar->tanggal->format('d/m/Y')) : ($kasKeluar->jenis_pengeluaran === 'Biaya Pemeliharaan' ? ($kasKeluar->tanggal_pemeliharaan?->format('d/m/Y') ?? $kasKeluar->tanggal->format('d/m/Y')) : $kasKeluar->tanggal->format('d/m/Y')) }}</td></tr>
    <tr><th>Jenis Pengeluaran</th><td>{{ $kasKeluar->jenis_pengeluaran_label }}</td></tr>
    @if($kasKeluar->detailPenggajian)
        <tr><th>Pegawai</th><td>{{ $kasKeluar->detailPenggajian->pegawai?->nama ?? 'Rekap pembayaran lama' }}</td></tr>
    @endif
    @if($kasKeluar->jenis_pengeluaran === 'Pembelian Perlengkapan')
        <tr><th>Nama Toko/Pemasok</th><td>{{ $kasKeluar->nama_toko }}</td></tr>
        <tr><th>Rincian Barang</th><td>
            <div class="table-wrap"><table><thead><tr><th>Nama Perlengkapan</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead><tbody>
                @forelse($kasKeluar->rincianPembelian as $rincian)
                    <tr>
                        <td>{{ $rincian->nama_perlengkapan }}</td>
                        <td>{{ $rincian->jumlah }} {{ $rincian->satuan }}</td>
                        <td class="currency">Rp {{ number_format($rincian->harga_satuan, 2, ',', '.') }}</td>
                        <td class="currency">Rp {{ number_format(round((float) $rincian->jumlah * (float) $rincian->harga_satuan, 2), 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>{{ $kasKeluar->nama_perlengkapan }}</td>
                        <td>{{ $kasKeluar->jumlah }} {{ $kasKeluar->satuan }}</td>
                        <td class="currency">Rp {{ number_format($kasKeluar->harga_satuan, 2, ',', '.') }}</td>
                        <td class="currency">Rp {{ number_format($kasKeluar->nominal, 2, ',', '.') }}</td>
                    </tr>
                @endforelse
            </tbody></table></div>
        </td></tr>
        <tr><th>Metode Pembayaran</th><td>{{ $kasKeluar->metode_pembayaran }}</td></tr>
        @if($kasKeluar->bukti_transaksi)
            <tr><th>{{ $kasKeluar->metode_pembayaran === 'Transfer' ? 'Bukti Transfer' : 'Bukti Transaksi' }}</th><td><a href="{{ route('kas-keluar.bukti', $kasKeluar) }}">Unduh bukti transaksi</a></td></tr>
        @endif
    @elseif($kasKeluar->jenis_pengeluaran === 'Biaya Renovasi')
        <tr><th>Nama Penerima</th><td>{{ $kasKeluar->nama_penerima }}</td></tr>
        <tr><th>Jenis Renovasi</th><td>{{ $kasKeluar->jenis_renovasi }}</td></tr>
        <tr><th>Deskripsi Pekerjaan</th><td>{{ $kasKeluar->deskripsi_pekerjaan }}</td></tr>
        @if($kasKeluar->bukti_transaksi)
            <tr><th>Bukti Pengajuan</th><td><a href="{{ route('kas-keluar.bukti', $kasKeluar) }}">Unduh bukti pengajuan</a></td></tr>
        @endif
        @if($kasKeluar->status === \App\Models\KasKeluar::STATUS_DISETUJUI)
            <tr><th>Tanggal Pembayaran</th><td>{{ $kasKeluar->dibayarkan_pada?->format('d/m/Y') ?? $kasKeluar->tanggal->format('d/m/Y') }}</td></tr>
            <tr><th>Metode Pembayaran</th><td>{{ $kasKeluar->metode_pembayaran }}</td></tr>
            <tr><th>Dibayar Oleh</th><td>{{ $kasKeluar->pembayar?->name ?? '-' }}</td></tr>
            @if($kasKeluar->bukti_pembayaran)
                <tr><th>Bukti Pembayaran</th><td><a class="btn btn-secondary" href="{{ route('kas-keluar.bukti-pembayaran', $kasKeluar) }}">Unduh bukti pembayaran</a></td></tr>
            @endif
        @endif
    @elseif($kasKeluar->jenis_pengeluaran === 'Biaya Pemeliharaan')
        <tr><th>Nama Penerima</th><td>{{ $kasKeluar->nama_penerima }}</td></tr>
        <tr><th>Nama Aset</th><td>{{ $kasKeluar->nama_aset }}</td></tr>
        <tr><th>Jenis Pemeliharaan</th><td>{{ $kasKeluar->jenis_pemeliharaan }}</td></tr>
        <tr><th>Deskripsi Pemeliharaan</th><td>{{ $kasKeluar->deskripsi_pemeliharaan }}</td></tr>
        @if($kasKeluar->status === \App\Models\KasKeluar::STATUS_DISETUJUI)
            <tr><th>Tanggal Pembayaran</th><td>{{ $kasKeluar->dibayarkan_pada?->format('d/m/Y') ?? $kasKeluar->tanggal->format('d/m/Y') }}</td></tr>
            <tr><th>Metode Pembayaran</th><td>{{ $kasKeluar->metode_pembayaran }}</td></tr>
            <tr><th>Dibayar Oleh</th><td>{{ $kasKeluar->pembayar?->name ?? '-' }}</td></tr>
            @if($kasKeluar->bukti_pembayaran)
                <tr><th>Bukti Pembayaran</th><td><a class="btn btn-secondary" href="{{ route('kas-keluar.bukti-pembayaran', $kasKeluar) }}">Unduh bukti pembayaran</a></td></tr>
            @endif
        @endif
    @endif
    @if($kasKeluar->jenis_pengeluaran !== 'Pembelian Perlengkapan')
        <tr><th>Status</th><td>{{ $kasKeluar->status }}</td></tr>
        @if($kasKeluar->alasan_penolakan)
            <tr><th>Alasan Penolakan</th><td>{{ $kasKeluar->alasan_penolakan }}</td></tr>
        @endif
    @endif
    @if($kasKeluar->pemroses)
        <tr><th>Diproses Oleh</th><td>{{ $kasKeluar->pemroses->name }}</td></tr>
    @endif
    <tr><th>Periode</th><td>{{ $kasKeluar->periode ? $kasKeluar->periode->bulan . '/' . $kasKeluar->periode->tahun : '-' }}</td></tr>
    <tr><th>Akun Beban</th><td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : (in_array($kasKeluar->status, [\App\Models\KasKeluar::STATUS_MENUNGGU_PERSETUJUAN, \App\Models\KasKeluar::STATUS_MENUNGGU_PEMBAYARAN], true) ? 'Dicatat setelah pembayaran' : '-') }}</td></tr>
    <tr><th>{{ in_array($kasKeluar->jenis_pengeluaran, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true) ? 'Nominal Biaya' : 'Nominal' }}</th><td class="currency">Rp {{ number_format($kasKeluar->nominal,0,',','.') }}</td></tr>
    <tr><th>Keterangan</th><td>{{ $kasKeluar->keterangan }}</td></tr>
</tbody></table></div>
@role('Admin Keuangan')
    @if(in_array($kasKeluar->jenis_pengeluaran, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true) && $kasKeluar->status === \App\Models\KasKeluar::STATUS_MENUNGGU_PEMBAYARAN)
        <div class="card card-pad" style="margin-top:16px">
            <h2>Bayar {{ $kasKeluar->jenis_pengeluaran }}</h2>
            <p>Pengajuan sudah disetujui Kepala Sekolah. Pilih metode pembayaran untuk mencatatnya ke kas keluar.</p>
            <form method="POST" action="{{ route($kasKeluar->jenis_pengeluaran === 'Biaya Renovasi' ? 'kas-keluar.bayar-renovasi' : 'kas-keluar.bayar-pemeliharaan', $kasKeluar) }}" enctype="multipart/form-data" x-data="{ metode: 'Cash' }">
                @csrf
                <div class="form-grid">
                    <label class="field">Metode Pembayaran
                        <select name="metode_pembayaran" x-model="metode" required>
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </label>
                    <template x-if="metode === 'Transfer'">
                        <label class="field">Bukti Transfer
                            <input type="file" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.pdf" required>
                            <small>Wajib untuk Transfer; format JPG, PNG, atau PDF; maksimal 5 MB.</small>
                        </label>
                    </template>
                </div>
                @error('pembayaran')<p class="badge badge-danger">{{ $message }}</p>@enderror
                <button class="btn btn-primary" style="margin-top:14px">Bayar dan Catat ke Kas Keluar</button>
            </form>
        </div>
    @endif
@endrole
@endsection
