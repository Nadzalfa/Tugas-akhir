<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kas_masuk', 'jenjang')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->string('jenjang', 10)->nullable()->after('jenis_sumber');
            });
        }

        foreach (DB::table('kas_masuk')->where('jenis_sumber', 'SPP')->whereNotNull('siswa_id')->get(['id', 'siswa_id']) as $transaksi) {
            $jenjang = DB::table('siswa')->where('id', $transaksi->siswa_id)->value('jenjang');
            if ($jenjang !== null) {
                DB::table('kas_masuk')->where('id', $transaksi->id)->update(['jenjang' => $jenjang]);
            }
        }

        if (Schema::hasColumn('siswa', 'nominal_spp')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->dropColumn('nominal_spp');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('siswa', 'nominal_spp') === false) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->decimal('nominal_spp', 15, 2)->default(0)->after('nomor_telepon');
            });
        }

        if (Schema::hasColumn('kas_masuk', 'jenjang')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->dropColumn('jenjang');
            });
        }
    }
};
