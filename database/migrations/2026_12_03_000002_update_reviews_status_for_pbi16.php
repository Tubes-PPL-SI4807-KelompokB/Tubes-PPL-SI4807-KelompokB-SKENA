<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-16 Manajemen Review dan Rating — status ulasan mengikuti status moderasi
 * proyek (tampil / disembunyikan / dihapus), menggantikan nilai lama "published".
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('reviews')->where('status', 'published')->update(['status' => 'tampil']);

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('status', 30)->default('tampil')->change();
        });
    }

    public function down(): void
    {
        DB::table('reviews')->where('status', 'tampil')->update(['status' => 'published']);

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('status', 30)->default('published')->change();
        });
    }
};
