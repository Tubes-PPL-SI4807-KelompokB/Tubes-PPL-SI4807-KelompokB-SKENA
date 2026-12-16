<?php

namespace Database\Seeders;

use App\Models\ModerasiKonten;
use App\Models\Portfolio;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * ModerasiKontenSeeder – PBI-03 bagian Moderasi Konten.
 * Contoh keputusan admin: satu jasa tetap tampil setelah ditinjau, satu portofolio disembunyikan.
 * Butuh data jasa & portofolio (ServiceSeeder, PortfolioSeeder). Tidak menulis bila data sudah ada.
 */
class ModerasiKontenSeeder extends Seeder
{
    public function run(): void
    {
        if (ModerasiKonten::exists()) {
            return;
        }

        $admin     = User::where('email', 'admin@skena.id')->first();
        $service   = Service::orderBy('id')->first();
        $portfolio = Portfolio::orderBy('id')->first();

        if (! $admin || (! $service && ! $portfolio)) {
            $this->command?->warn('[ModerasiKontenSeeder] Butuh akun admin dan data jasa/portofolio – jalankan UserSeeder, ServiceSeeder, PortfolioSeeder dulu.');

            return;
        }

        $decisions = array_filter([
            $service ? ['service', $service->id, ModerasiKonten::TAMPIL, 'Sudah ditinjau: deskripsi jasa sesuai aturan.', 4] : null,
            $portfolio ? ['portfolio', $portfolio->id, ModerasiKonten::DISEMBUNYIKAN, 'Tautan portofolio mengarah ke situs di luar platform.', 1] : null,
        ]);

        foreach ($decisions as [$type, $id, $status, $reason, $daysAgo]) {
            $at = now()->subDays($daysAgo);

            ModerasiKonten::create([
                'moderator_id' => $admin->id,
                'content_type' => $type,
                'content_id'   => $id,
                'status'       => $status,
                'action'       => ModerasiKonten::ACTIONS[$status],
                'reason'       => $reason,
                'moderated_at' => $at,
            ])->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }
    }
}
