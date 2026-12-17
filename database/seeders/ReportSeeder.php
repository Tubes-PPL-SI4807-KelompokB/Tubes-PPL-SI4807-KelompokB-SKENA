<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Report;
use App\Models\User;

class ReportSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->warn('Tidak ada user. ReportSeeder dilewati.');
            return;
        }

        foreach ($users->take(5) as $user) {
            Report::firstOrCreate(
                [
                    'reporter_id'  => $user->id,
                    'content_type' => 'review',
                    'content_id'   => 1,
                    'reason'       => 'Konten tidak sesuai',
                ],
                [
                    'description' => 'Laporan dibuat untuk kebutuhan pengujian.',
                    'status'      => 'baru',
                ]
            );
        }
    }
}