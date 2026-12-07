<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->string('nomor_surat_pengajuan', 50)->nullable()->unique()->after('nomor_transaksi');
        });
    }

    public function down(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropUnique(['nomor_surat_pengajuan']);
            $table->dropColumn('nomor_surat_pengajuan');
        });
    }
};
