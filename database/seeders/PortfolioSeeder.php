<?php

namespace Database\Seeders;

use App\Models\Portfolio;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * PBI-06 Manajemen Portfolio — contoh portofolio (jenis tautan) untuk jasa contoh
 * dari ServiceSeeder. Bisa dijalankan sendiri: php artisan db:seed --class=PortfolioSeeder
 */
class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::pluck('id', 'judul');

        if ($services->isEmpty()) {
            $this->command?->warn('[PortfolioSeeder] Belum ada jasa – jalankan ServiceSeeder dulu.');
            return;
        }

        // [judul jasa, judul portofolio, deskripsi, tautan, tampil?]
        $rows = [
            ['Desain presentasi (PPT)', 'Slide Sidang Skripsi Teknik Industri', 'Redesain 18 slide sidang dengan grafik hasil penelitian dan alur metode yang lebih ringkas.', 'https://drive.google.com/', true],
            ['Desain presentasi (PPT)', 'Pitch Deck Lomba Business Plan', '12 slide pitch deck untuk lomba tingkat nasional.', 'https://www.canva.com/', true],
            ['Tutor SQL per jam', 'Modul Latihan JOIN dan GROUP BY', 'Kumpulan soal latihan SQL beserta pembahasan untuk praktikum basis data.', 'https://github.com/', true],
            ['Edit video 1 menit', 'Video Profil UKM Fotografi', 'Video profil 60 detik dengan subtitle dan musik bebas royalti.', 'https://www.youtube.com/', false],
            ['Setup website portofolio', 'Landing Page Event Himpunan', 'Landing page satu halaman untuk pendaftaran acara himpunan.', 'https://example.com/', true],
        ];

        foreach ($rows as [$serviceTitle, $title, $description, $url, $visible]) {
            if (! $services->has($serviceTitle)) {
                continue;
            }

            Portfolio::updateOrCreate(
                ['service_id' => $services[$serviceTitle], 'title' => $title],
                [
                    'description'  => $description,
                    'external_url' => $url,
                    'file_path'    => null,
                    'status'       => $visible ? Portfolio::TAMPIL : Portfolio::DISEMBUNYIKAN,
                ],
            );
        }
    }
}
