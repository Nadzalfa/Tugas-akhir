@extends('layouts.app')
@php
    $modeEdit = $pengeluaran !== null;
    $itemsAwal = old('items');
    if (!is_array($itemsAwal)) {
        $itemsAwal = $pengeluaran
            ? $pengeluaran->rincianPembelian->map(fn ($item) => [
                'nama_perlengkapan' => $item->nama_perlengkapan,
                'jumlah' => $item->jumlah,
                'satuan' => $item->satuan,
                'harga_satuan' => $item->harga_satuan,
            ])->all()
            : [];
        if ($itemsAwal === [] && $pengeluaran) {
            $itemsAwal = [[
                'nama_perlengkapan' => $pengeluaran->nama_perlengkapan,
                'jumlah' => $pengeluaran->jumlah,
                'satuan' => $pengeluaran->satuan,
                'harga_satuan' => $pengeluaran->harga_satuan,
            ]];
        } elseif ($itemsAwal === []) {
            $itemsAwal = [['nama_perlengkapan' => '', 'jumlah' => '', 'satuan' => '', 'harga_satuan' => '']];
        }
    }
@endphp
@section('title', $modeEdit ? 'Perbaiki Pengeluaran' : match($jenisTerpilih) { 'Pembelian Perlengkapan' => 'Form Pembelian Perlengkapan', 'Biaya Renovasi' => 'Form Biaya Renovasi', 'Biaya Pemeliharaan' => 'Form Biaya Pemeliharaan', default => 'Tambah Pengeluaran' })
@section('content')
<div class="page-title"><h1>{{ $modeEdit ? 'Perbaiki Pengeluaran' : match($jenisTerpilih) { 'Pembelian Perlengkapan' => 'Form Pembelian Perlengkapan', 'Biaya Renovasi' => 'Form Biaya Renovasi', 'Biaya Pemeliharaan' => 'Form Biaya Pemeliharaan', default => 'Tambah Pengeluaran' } }}</h1><a class="btn btn-secondary" href="{{ $modeEdit ? route('kas-keluar.show', $pengeluaran) : ($jenisTerpilih ? route('kas-keluar.index', ['jenis_pengeluaran' => $jenisTerpilih]) : route('kas-keluar.index')) }}">Kembali</a></div>
<div class="card card-pad">
    @if($modeEdit)
        <p>Pengajuan {{ $pengeluaran->nomor_transaksi }} ditolak. Alasan: <strong>{{ $pengeluaran->alasan_penolakan ?: 'Tidak ada alasan yang dicatat.' }}</strong></p>
        <p>{{ $pengeluaran->jenis_pengeluaran === 'Pembelian Perlengkapan' ? 'Perbaiki data lalu simpan pembelian kembali.' : 'Perbaiki data lalu ajukan ulang kepada Kepala Sekolah untuk persetujuan.' }}</p>
    @endif
    <div class="card metric" style="margin-bottom:14px"><div class="metric-label">Saldo kas tersedia</div><div class="metric-value">Rp {{ number_format($saldoKas,0,',','.') }}</div></div>
    <form method="POST" action="{{ $modeEdit ? route('kas-keluar.update', $pengeluaran) : route('kas-keluar.store') }}" enctype="multipart/form-data"
        x-data="{
            jenis: @js(old('jenis_pengeluaran', $jenisTerpilih)),
            modeEdit: @js($modeEdit),
            metodePembayaran: @js(old('metode_pembayaran', $pengeluaran?->metode_pembayaran ?? 'Cash')),
            buktiAda: @js((bool) ($pengeluaran?->metode_pembayaran === 'Transfer' && $pengeluaran?->bukti_transaksi)),
            items: @js($itemsAwal),
            tambahItem() {
                this.items.push({ nama_perlengkapan: '', jumlah: '', satuan: '', harga_satuan: '' });
            },
            hapusItem(index) {
                if (this.items.length > 1) this.items.splice(index, 1);
            },
            parseHarga(value) {
                const raw = String(value).trim().replace(/\s/g, '');
                const normalized = raw.includes(',')
                    ? raw.replace(/\./g, '').replace(',', '.')
                    : (/^\d{1,3}(\.\d{3})+$/.test(raw) ? raw.replace(/\./g, '') : raw);
                return Number(normalized) || 0;
            },
            subtotal(item) {
                return Math.round((Number(item.jumlah) || 0) * this.parseHarga(item.harga_satuan) * 100) / 100;
            },
            get totalPembelian() {
                return Math.round(this.items.reduce((total, item) => total + this.subtotal(item), 0) * 100) / 100;
            }
        }">
        @csrf
        @if($modeEdit) @method('PUT') @endif
        <div class="form-grid">
            <template x-if="jenis === 'Pembelian Perlengkapan'">
                <label class="field">Nomor Transaksi<input value="{{ old('nomor_transaksi', $nomorTransaksi) }}" @if(!$modeEdit) name="nomor_transaksi" @endif readonly></label>
            </template>
            <template x-if="jenis === 'Biaya Renovasi'">
                <label class="field">Nomor Transaksi<input name="nomor_transaksi" value="{{ old('nomor_transaksi', $nomorTransaksi) }}" readonly></label>
            </template>
            <template x-if="jenis === 'Biaya Pemeliharaan'">
                <label class="field">Nomor Transaksi<input value="{{ old('nomor_transaksi', $nomorTransaksi) }}" @if(!$modeEdit) name="nomor_transaksi" @endif readonly></label>
            </template>
            <label class="field"><span x-text="jenis === 'Pembelian Perlengkapan' ? 'Tanggal Pembelian' : (jenis === 'Biaya Renovasi' ? 'Tanggal Renovasi' : (jenis === 'Biaya Pemeliharaan' ? 'Tanggal Pengeluaran' : 'Tanggal'))"></span><input type="date" name="tanggal" value="{{ old('tanggal', $pengeluaran?->tanggal?->toDateString() ?? now()->toDateString()) }}" required></label>
            @if($jenisTerpilih)
                <input type="hidden" name="jenis_pengeluaran" value="{{ $jenisTerpilih }}">
                <label class="field">Kategori Pengeluaran<input value="{{ $jenisTerpilih === 'Biaya Pemeliharaan' ? 'Biaya Pemeliharaan' : $jenisTerpilih }}" readonly></label>
            @else
                <label class="field">Kategori Pengeluaran
                    <select name="jenis_pengeluaran" x-model="jenis" required>
                        <option value="">Pilih jenis pengeluaran</option>
                        @foreach($jenisPengeluaran as $jenis)
                            <option value="{{ $jenis }}">{{ $jenis }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <template x-if="jenis === 'Pembelian Perlengkapan'">
                <div class="form-grid field full">
                    <label class="field">Nama Toko/Pemasok<input type="text" name="nama_toko" maxlength="150" value="{{ old('nama_toko', $pengeluaran?->nama_toko) }}" required></label>
                    <template x-for="(item, index) in items" :key="index">
                        <div class="form-grid field full card card-pad">
                            <strong x-text="'Barang ' + (index + 1)"></strong>
                            <label class="field">Nama Perlengkapan<input type="text" :name="'items[' + index + '][nama_perlengkapan]'" x-model="item.nama_perlengkapan" maxlength="150" required></label>
                            <label class="field">Jumlah<input type="number" :name="'items[' + index + '][jumlah]'" x-model="item.jumlah" min="0.001" step="0.001" required></label>
                            <label class="field">Satuan<input type="text" :name="'items[' + index + '][satuan]'" x-model="item.satuan" list="satuan-perlengkapan" maxlength="50" placeholder="Contoh: pcs, pak, rim, liter" required><datalist id="satuan-perlengkapan"><option value="pcs"><option value="pak"><option value="rim"><option value="liter"></datalist></label>
                            <label class="field">Harga Satuan (Rp)
                                <input type="text" inputmode="decimal" x-model="item.harga_satuan" required>
                                <input type="hidden" :name="'items[' + index + '][harga_satuan]'" :value="parseHarga(item.harga_satuan)">
                            </label>
                            <div class="field">Subtotal: Rp <span x-text="subtotal(item).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 })"></span></div>
                            <button type="button" class="btn btn-secondary" x-show="items.length > 1" @click="hapusItem(index)">Hapus Barang</button>
                        </div>
                    </template>
                    <button type="button" class="btn btn-secondary" @click="tambahItem()">+ Tambah Barang</button>
                    <label class="field full">Total Pembelian
                        <div class="card card-pad" style="font-weight:700"><span x-text="totalPembelian.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 })">0</span></div>
                        <small>Total seluruh barang</small>
                    </label>
                    <label class="field">Metode Pembayaran
                        <select name="metode_pembayaran" x-model="metodePembayaran" required>
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </label>
                    <label class="field full"><span x-text="metodePembayaran === 'Transfer' ? 'Bukti Transfer' : 'Bukti Transaksi (opsional)'">Bukti Transaksi (opsional)</span>
                        @if($pengeluaran?->bukti_transaksi)<small>Bukti saat ini: <a href="{{ route('kas-keluar.bukti', $pengeluaran) }}">Unduh</a></small>@endif
                        <input type="file" name="bukti_transaksi" accept=".jpg,.jpeg,.png,.pdf" x-bind:required="metodePembayaran === 'Transfer' && !buktiAda" @change="buktiAda = $event.target.files.length > 0 || buktiAda"><small>Format JPG, PNG, atau PDF; maksimal 5 MB. Bukti wajib untuk pembayaran transfer.</small>
                    </label>
                </div>
            </template>

            <template x-if="jenis === 'Biaya Renovasi'">
                <div class="form-grid field full">
                    <label class="field">Nama Penerima<input type="text" name="nama_penerima" maxlength="150" value="{{ old('nama_penerima', $pengeluaran?->nama_penerima) }}" required></label>
                    <label class="field">Jenis Renovasi<input type="text" name="jenis_renovasi" maxlength="150" value="{{ old('jenis_renovasi', $pengeluaran?->jenis_renovasi) }}" required></label>
                    <label class="field full">Deskripsi Pekerjaan<textarea name="deskripsi_pekerjaan" maxlength="2000" required>{{ old('deskripsi_pekerjaan', $pengeluaran?->deskripsi_pekerjaan) }}</textarea></label>
                    <label class="field">Nominal Biaya (Rp)<input type="number" name="nominal" min="0.01" step="0.01" value="{{ old('nominal', $pengeluaran?->nominal) }}" required></label>
                    <label class="field full">Bukti Transaksi
                        @if($pengeluaran?->bukti_transaksi)<small>Bukti saat ini: <a href="{{ route('kas-keluar.bukti', $pengeluaran) }}">Unduh</a></small>@endif
                        <input type="file" name="bukti_transaksi" accept=".jpg,.jpeg,.png,.pdf"><small>Format JPG, PNG, atau PDF; maksimal 5 MB.</small>
                    </label>
                </div>
            </template>

            <template x-if="jenis === 'Biaya Pemeliharaan'">
                <div class="form-grid field full">
                    <label class="field">Nama Penerima<input type="text" name="nama_penerima" maxlength="150" value="{{ old('nama_penerima', $pengeluaran?->nama_penerima) }}" required></label>
                    <label class="field">Nama Aset<input type="text" name="nama_aset" maxlength="150" value="{{ old('nama_aset', $pengeluaran?->nama_aset) }}" required></label>
                    <label class="field">Jenis Pemeliharaan
                        <select name="jenis_pemeliharaan" required>
                            <option value="">Pilih jenis pemeliharaan</option>
                            @foreach(['Perawatan', 'Perbaikan'] as $jenisPemeliharaan)
                                <option value="{{ $jenisPemeliharaan }}" {{ old('jenis_pemeliharaan', $pengeluaran?->jenis_pemeliharaan) === $jenisPemeliharaan ? 'selected' : '' }}>{{ $jenisPemeliharaan }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">Nominal Biaya (Rp)<input type="number" name="nominal" min="0.01" step="0.01" value="{{ old('nominal', $pengeluaran?->nominal) }}" required></label>
                    <label class="field full">Deskripsi Pemeliharaan<textarea name="deskripsi_pemeliharaan" maxlength="2000" required>{{ old('deskripsi_pemeliharaan', $pengeluaran?->deskripsi_pemeliharaan) }}</textarea></label>
                </div>
            </template>

            <template x-if="jenis !== 'Pembelian Perlengkapan' && jenis !== 'Biaya Renovasi' && jenis !== 'Biaya Pemeliharaan'">
                <label class="field">Nominal<input type="number" name="nominal" min="0.01" step="0.01" value="{{ old('nominal', $pengeluaran?->nominal) }}" required></label>
            </template>
            <label class="field full">Keterangan<textarea name="keterangan" maxlength="255" required>{{ old('keterangan', $pengeluaran?->keterangan) }}</textarea></label>
        </div>
        @error('pengeluaran')<p class="badge badge-danger">{{ $message }}</p>@enderror
        <div style="margin-top:16px"><button class="btn btn-primary" x-text="jenis === 'Pembelian Perlengkapan' ? 'Simpan Pembelian' : (modeEdit ? 'Simpan & Ajukan Ulang' : 'Ajukan Pengeluaran')">{{ $jenisTerpilih === 'Pembelian Perlengkapan' ? 'Simpan Pembelian' : ($modeEdit ? 'Simpan & Ajukan Ulang' : 'Ajukan Pengeluaran') }}</button></div>
    </form>
</div>
@endsection
