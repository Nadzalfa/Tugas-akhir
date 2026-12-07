<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->string('metode_pembayaran', 20)->default('Cash')->after('nominal');
        });
    }

    public function down(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropColumn('metode_pembayaran');
        });
    }
};
