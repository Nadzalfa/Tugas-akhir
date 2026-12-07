<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'nama_penerima' => fn (Blueprint $table) => $table->string('nama_penerima', 150),
            'jenis_renovasi' => fn (Blueprint $table) => $table->string('jenis_renovasi', 150),
            'deskripsi_pekerjaan' => fn (Blueprint $table) => $table->text('deskripsi_pekerjaan'),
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
        foreach (['deskripsi_pekerjaan', 'jenis_renovasi', 'nama_penerima'] as $name) {
            if (Schema::hasColumn('kas_keluar', $name)) {
                Schema::table('kas_keluar', function (Blueprint $table) use ($name) {
                    $table->dropColumn($name);
                });
            }
        }
    }
};
