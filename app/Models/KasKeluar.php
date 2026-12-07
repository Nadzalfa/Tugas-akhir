<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KasKeluar extends Model
{
    public const STATUS_MENUNGGU_PERSETUJUAN = 'Menunggu Persetujuan';
    public const STATUS_DISETUJUI = 'Disetujui';
    public const STATUS_MENUNGGU_PEMBAYARAN = 'Menunggu Pembayaran';
    public const STATUS_DITOLAK = 'Ditolak';

    public const JENIS_PENGELUARAN = [
        'Pembelian Perlengkapan' => '5002',
        'Biaya Renovasi' => '5003',
        'Biaya Pemeliharaan' => '5004',
    ];

    protected $table = 'kas_keluar';
    protected $fillable = ['nomor_transaksi', 'periode_penggajian_id', 'detail_penggajian_id', 'jenis_pengeluaran', 'nama_toko', 'nama_perlengkapan', 'jumlah', 'satuan', 'harga_satuan', 'nama_penerima', 'jenis_renovasi', 'deskripsi_pekerjaan', 'nama_aset', 'jenis_pemeliharaan', 'deskripsi_pemeliharaan', 'bukti_transaksi', 'bukti_pembayaran', 'tanggal', 'tanggal_renovasi', 'tanggal_pemeliharaan', 'nominal', 'metode_pembayaran', 'keterangan', 'dibuat_oleh', 'status', 'alasan_penolakan', 'diproses_oleh', 'diproses_pada', 'dibayar_oleh', 'dibayarkan_pada'];
    protected function casts(): array
    {
        return ['tanggal' => 'date', 'tanggal_renovasi' => 'date', 'tanggal_pemeliharaan' => 'date', 'nominal' => 'decimal:2', 'jumlah' => 'decimal:3', 'harga_satuan' => 'decimal:2', 'diproses_pada' => 'datetime', 'dibayarkan_pada' => 'datetime'];
    }
    public function periode() { return $this->belongsTo(PeriodePenggajian::class, 'periode_penggajian_id'); }
    public function detailPenggajian() { return $this->belongsTo(DetailPenggajian::class, 'detail_penggajian_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function pemroses() { return $this->belongsTo(User::class, 'diproses_oleh'); }
    public function pembayar() { return $this->belongsTo(User::class, 'dibayar_oleh'); }
    public function getJenisPengeluaranLabelAttribute(): string
    {
        return $this->jenis_pengeluaran
            ?? ($this->detailPenggajian ? 'Biaya Penggajian' : 'Kas Keluar');
    }

    public function jurnal() { return $this->morphOne(JurnalUmum::class, 'referensi', 'referensi_tipe', 'referensi_id'); }

    public function rincianPembelian(): HasMany
    {
        return $this->hasMany(RincianPembelianPerlengkapan::class);
    }
}
