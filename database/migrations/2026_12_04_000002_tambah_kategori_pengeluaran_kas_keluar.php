<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->foreignId('periode_penggajian_id')->nullable()->change();
        });

        if (!Schema::hasColumn('kas_keluar', 'jenis_pengeluaran')) {
            Schema::table('kas_keluar', function (Blueprint $table) {
                $table->string('jenis_pengeluaran', 50)->nullable()->after('nomor_transaksi');
            });
        }

        $now = now();
        DB::table('akun')->insertOrIgnore([
            ['kode' => '5002', 'nama' => 'Beban Perlengkapan', 'jenis' => 'beban', 'posisi_normal' => 'debit', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => '5003', 'nama' => 'Biaya Renovasi', 'jenis' => 'beban', 'posisi_normal' => 'debit', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => '5004', 'nama' => 'Biaya Pemeliharaan', 'jenis' => 'beban', 'posisi_normal' => 'debit', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        if (DB::table('kas_keluar')->whereNotNull('jenis_pengeluaran')->exists()) {
            throw new RuntimeException('Hapus transaksi pengeluaran tambahan sebelum membatalkan migrasi.');
        }

        if (DB::table('kas_keluar')->whereNull('periode_penggajian_id')->exists()) {
            throw new RuntimeException('Kas Keluar tanpa periode penggajian masih tersedia.');
        }

        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropColumn('jenis_pengeluaran');
            $table->foreignId('periode_penggajian_id')->nullable(false)->change();
        });
    }
};
