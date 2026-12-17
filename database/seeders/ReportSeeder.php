<?php

namespace Database\Seeders;

use App\Models\Portfolio;
use App\Models\Report;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * PBI-18: contoh laporan pengguna di tiga tahap (Baru, Diproses, Selesai).
 * Idempoten: aman dijalankan berulang.
 */
class ReportSeeder extends Seeder
{
    public function run(): void
    {
        $reporter = User::where('email', 'rizal@student.telkomuniversity.ac.id')->first()
            ?? User::whereDoesntHave('role', fn ($q) => $q->where('name', 'admin'))->first();
        $admin = User::where('email', 'admin@skena.id')->first();
        $service = Service::orderBy('id')->first();
        $portfolio = Portfolio::orderBy('id')->first();

        if (! $reporter || ! $service) {
            $this->command?->warn('ReportSeeder dilewati: butuh pengguna dan jasa (jalankan UserSeeder & ServiceSeeder dulu).');

            return;
        }

        $rows = [
            [
                'content_type' => 'service', 'content_id' => $service->id,
                'reason' => 'Transaksi di luar platform',
                'description' => 'Penyedia meminta pembayaran lewat transfer langsung di luar SKENA.',
                'status' => Report::BARU,
            ],
            [
                'content_type' => 'service', 'content_id' => $service->id,
                'reason' => 'Penipuan atau informasi menyesatkan',
                'description' => 'Harga di judul berbeda dengan harga saat request diajukan.',
                'status' => Report::DIPROSES,
            ],
        ];

        if ($portfolio) {
            $rows[] = [
                'content_type' => 'portfolio', 'content_id' => $portfolio->id,
                'reason' => 'Plagiat atau melanggar hak cipta',
                'description' => 'Gambar portofolio ini sama persis dengan karya orang lain di internet.',
                'status' => Report::SELESAI,
                'resolution_notes' => 'Sudah dicek: karya milik penyedia sendiri, tidak ada pelanggaran.',
            ];
        }

        foreach ($rows as $row) {
            $handled = $row['status'] !== Report::BARU;

            Report::updateOrCreate(
                ['reporter_id' => $reporter->id, 'content_type' => $row['content_type'], 'content_id' => $row['content_id'], 'reason' => $row['reason']],
                $row + [
                    'handled_by' => $handled ? $admin?->id : null,
                    'handled_at' => $handled ? now()->subDay() : null,
                ],
            );
        }
    }
}
