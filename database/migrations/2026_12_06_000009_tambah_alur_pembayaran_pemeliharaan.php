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
            $table->date('tanggal_pemeliharaan')->nullable()->after('tanggal_renovasi');
        });

        DB::table('kas_keluar')
            ->where('jenis_pengeluaran', 'Biaya Pemeliharaan')
            ->update(['tanggal_pemeliharaan' => DB::raw('tanggal')]);
    }

    public function down(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropColumn('tanggal_pemeliharaan');
        });
    }
};
