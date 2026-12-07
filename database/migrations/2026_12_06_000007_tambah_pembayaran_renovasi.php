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
            $table->date('tanggal_renovasi')->nullable()->after('tanggal');
            $table->string('bukti_pembayaran', 255)->nullable()->after('bukti_transaksi');
            $table->foreignId('dibayar_oleh')->nullable()->after('diproses_oleh')->constrained('users')->nullOnDelete();
            $table->timestamp('dibayarkan_pada')->nullable()->after('dibayar_oleh');
            $table->string('metode_pembayaran', 20)->nullable()->default(null)->change();
        });

        DB::table('kas_keluar')
            ->where('jenis_pengeluaran', 'Biaya Renovasi')
            ->update(['tanggal_renovasi' => DB::raw('tanggal')]);
    }

    public function down(): void
    {
        DB::table('kas_keluar')->whereNull('metode_pembayaran')->update(['metode_pembayaran' => 'Cash']);

        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibayar_oleh');
            $table->dropColumn(['tanggal_renovasi', 'bukti_pembayaran', 'dibayarkan_pada']);
            $table->string('metode_pembayaran', 20)->default('Cash')->nullable(false)->change();
        });
    }
};
