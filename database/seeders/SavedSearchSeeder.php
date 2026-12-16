<?php

namespace Database\Seeders;

use App\Models\SavedSearch;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class SavedSearchSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'rizal@student.telkomuniversity.ac.id')->first();
        if (!$user) {
            return;
        }

        $category = ServiceCategory::where('nama_kategori', 'Desain')->first();

        SavedSearch::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Jasa desain UKM'],
            [
                'keyword' => 'PPT logo poster',
                'filters' => [
                    'category_id' => $category?->id,
                    'min_price' => 10000,
                    'max_price' => 100000,
                    'min_rating' => 4,
                    'duration' => '3 hari',
                ],
            ]
        );
    }
}
