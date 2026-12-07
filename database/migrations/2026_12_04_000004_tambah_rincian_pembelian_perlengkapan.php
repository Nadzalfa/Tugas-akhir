<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'nama_toko' => fn (Blueprint $table) => $table->string('nama_toko', 150),
            'nama_perlengkapan' => fn (Blueprint $table) => $table->string('nama_perlengkapan', 150),
            'jumlah' => fn (Blueprint $table) => $table->decimal('jumlah', 12, 3),
            'satuan' => fn (Blueprint $table) => $table->string('satuan', 50),
            'harga_satuan' => fn (Blueprint $table) => $table->decimal('harga_satuan', 15, 2),
            'bukti_transaksi' => fn (Blueprint $table) => $table->string('bukti_transaksi'),
        ];

        foreach ($columns as $name => $addColumn) {
            if (!Schema::hasColumn('kas_keluar', $name)) {
                Schema::table('kas_keluar', function (Blueprint $table) use ($addColumn) {
                    $addColumn($table)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['bukti_transaksi', 'harga_satuan', 'satuan', 'jumlah', 'nama_perlengkapan', 'nama_toko'] as $name) {
            if (Schema::hasColumn('kas_keluar', $name)) {
                Schema::table('kas_keluar', function (Blueprint $table) use ($name) {
                    $table->dropColumn($name);
                });
            }
        }
    }
};
