<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rincian_pembelian_perlengkapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kas_keluar_id')->constrained('kas_keluar')->cascadeOnDelete();
            $table->string('nama_perlengkapan', 150);
            $table->decimal('jumlah', 12, 3);
            $table->string('satuan', 50);
            $table->decimal('harga_satuan', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_pembelian_perlengkapan');
    }
};
