<?php

namespace Database\Seeders;

use App\Models\Favorite;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'rizal@student.telkomuniversity.ac.id')->first();
        if (!$user) {
            return;
        }

        $services = Service::where('status', 'aktif')->take(3)->get();
        foreach ($services as $index => $service) {
            Favorite::firstOrCreate(
                ['user_id' => $user->id, 'service_id' => $service->id],
                ['note' => $index === 0 ? 'Pertimbangkan untuk tugas UKM.' : null]
            );
        }
    }
}
