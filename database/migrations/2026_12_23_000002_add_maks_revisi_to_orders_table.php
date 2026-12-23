<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-11/14: batas revisi disalin dari jasa saat request diterima, supaya perubahan
 * batas di jasa tidak mengubah pesanan yang sedang berjalan. NULL = pesanan lama,
 * memakai batas jasa saat ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('maks_revisi')->nullable()->after('harga_final');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('maks_revisi');
        });
    }
};
