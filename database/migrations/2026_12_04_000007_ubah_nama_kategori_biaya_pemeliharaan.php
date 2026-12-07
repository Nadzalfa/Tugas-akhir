<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('kas_keluar')
            ->where('jenis_pengeluaran', 'Biaya Pemeliharaan Aset')
            ->update(['jenis_pengeluaran' => 'Biaya Pemeliharaan']);

        DB::table('akun')
            ->where('kode', '5004')
            ->where('nama', 'Biaya Pemeliharaan Aset')
            ->update(['nama' => 'Biaya Pemeliharaan']);
    }

    public function down(): void
    {
        DB::table('kas_keluar')
            ->where('jenis_pengeluaran', 'Biaya Pemeliharaan')
            ->update(['jenis_pengeluaran' => 'Biaya Pemeliharaan Aset']);

        DB::table('akun')
            ->where('kode', '5004')
            ->where('nama', 'Biaya Pemeliharaan')
            ->update(['nama' => 'Biaya Pemeliharaan Aset']);
    }
};
