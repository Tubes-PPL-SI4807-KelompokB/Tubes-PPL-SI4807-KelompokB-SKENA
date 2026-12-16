<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Database\Seeder;

/**
 * PBI-02 Manajemen Skill — katalog skill per kategori + skill contoh milik
 * Earliyanza (sesuai desain p02-1: 6 skill, 3 unggulan).
 * Bisa dijalankan sendiri: php artisan db:seed --class=SkillSeeder
 * Tanpa akun Earliyanza, hanya katalog yang diisi.
 */
class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Desain'  => ['Desain Presentasi', 'Desain UI Figma', 'Desain Poster', 'Desain Logo'],
            'Tutor'   => ['SQL & Basis Data', 'Pemrograman Python', 'Statistika Dasar', 'Akuntansi Dasar'],
            'Video'   => ['Editing Video', 'Motion Graphic', 'Subtitle Video'],
            'Web'     => ['HTML & CSS Dasar', 'Laravel', 'Setup WordPress'],
            'Dokumen' => ['Analisis Data Excel', 'Format Laporan Word', 'Transkripsi'],
        ];

        foreach ($catalog as $category => $names) {
            foreach ($names as $name) {
                Skill::firstOrCreate(['name' => $name, 'category' => $category]);
            }
        }

        $owner = User::where('email', 'earliyanza@student.telkomuniversity.ac.id')->first();
        if (! $owner) {
            return;
        }

        // [kategori, nama, tingkat, pengalaman (bulan), unggulan]
        $mine = [
            ['Desain',  'Desain Presentasi',   'mahir',    24, true],
            ['Tutor',   'SQL & Basis Data',    'menengah', 12, true],
            ['Video',   'Editing Video',       'menengah', 8,  false],
            ['Dokumen', 'Analisis Data Excel', 'mahir',    24, true],
            ['Desain',  'Desain UI Figma',     'pemula',   6,  false],
            ['Web',     'HTML & CSS Dasar',    'menengah', 12, false],
        ];

        foreach ($mine as [$category, $name, $level, $months, $featured]) {
            $skill = Skill::where(['name' => $name, 'category' => $category])->first();

            $userSkill = UserSkill::firstOrNew(['user_id' => $owner->id, 'skill_id' => $skill->id]);
            $userSkill->fill(['proficiency' => $level, 'is_featured' => $featured])->setExperience($months)->save();
        }
    }
}
