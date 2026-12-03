<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            ServiceCategorySeeder::class,
            SkillSeeder::class,
            ServiceSeeder::class,
            VoucherSeeder::class,
            FavoriteSeeder::class,
            SavedSearchSeeder::class,
        ]);
    }
}
