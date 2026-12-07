<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->decimal('nominal_spp', 15, 2)->nullable()->after('nomor_telepon');
            $table->date('periode_mulai')->nullable()->after('nominal_spp');
            $table->date('periode_selesai')->nullable()->after('periode_mulai');
        });

        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->date('periode_spp')->nullable()->after('jenjang');
            $table->index(['siswa_id', 'periode_spp']);
        });

        DB::table('kas_masuk')
            ->where('jenis_sumber', 'SPP')
            ->whereNull('periode_spp')
            ->orderBy('id')
            ->chunkById(500, function ($transaksi) {
                foreach ($transaksi as $item) {
                    DB::table('kas_masuk')
                        ->where('id', $item->id)
                        ->update(['periode_spp' => Carbon::parse($item->tanggal)->startOfMonth()->toDateString()]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->dropIndex(['siswa_id', 'periode_spp']);
            $table->dropColumn('periode_spp');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn(['nominal_spp', 'periode_mulai', 'periode_selesai']);
        });
    }
};
