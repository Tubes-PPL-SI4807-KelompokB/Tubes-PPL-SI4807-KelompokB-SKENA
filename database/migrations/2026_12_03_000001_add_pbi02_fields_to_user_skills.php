<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-02 Manajemen Skill — kolom tambahan untuk desain "PBI-02 Skill":
 * lama pengalaman disimpan dalam bulan (form memakai angka + Bulan/Tahun) dan
 * nama asli berkas bukti keahlian ditampilkan di kartu skill.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_skills', function (Blueprint $table) {
            $table->unsignedSmallInteger('experience_months')->default(0)->after('experience_years');
            $table->string('proof_name')->nullable()->after('proof_path');
        });
    }

    public function down(): void
    {
        Schema::table('user_skills', function (Blueprint $table) {
            $table->dropColumn(['experience_months', 'proof_name']);
        });
    }
};
