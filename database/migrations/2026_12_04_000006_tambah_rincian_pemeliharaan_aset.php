<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'nama_aset' => fn (Blueprint $table) => $table->string('nama_aset', 150),
            'jenis_pemeliharaan' => fn (Blueprint $table) => $table->string('jenis_pemeliharaan', 30),
            'deskripsi_pemeliharaan' => fn (Blueprint $table) => $table->text('deskripsi_pemeliharaan'),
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
        foreach (['deskripsi_pemeliharaan', 'jenis_pemeliharaan', 'nama_aset'] as $name) {
            if (Schema::hasColumn('kas_keluar', $name)) {
                Schema::table('kas_keluar', function (Blueprint $table) use ($name) {
                    $table->dropColumn($name);
                });
            }
        }
    }
};
