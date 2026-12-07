<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach (['kas_keluar' => 'KK', 'kas_masuk' => 'KM'] as $table => $prefix) {
                $ids = DB::table($table)->orderBy('id')->pluck('id');

                foreach ($ids as $id) {
                    DB::table($table)->where('id', $id)->update([
                        'nomor_transaksi' => '__TEMP_' . $prefix . '_' . $id,
                    ]);
                }

                foreach ($ids as $index => $id) {
                    DB::table($table)->where('id', $id)->update([
                        'nomor_transaksi' => $prefix . '-' . str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Historical transaction numbers remain sequential after rollback.
    }
};
