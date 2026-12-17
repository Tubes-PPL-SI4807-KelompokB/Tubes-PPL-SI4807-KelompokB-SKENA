<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Notification;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            Notification::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'title' => 'Pesanan Baru',
                ],
                [
                    'message' => 'Kamu memiliki pesanan baru.',
                ]
            );
        }
    }
}
