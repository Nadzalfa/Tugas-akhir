<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->string('status', 32)->default('Disetujui')->index();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('diproses_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diproses_oleh');
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'alasan_penolakan', 'diproses_pada']);
        });
    }
};
