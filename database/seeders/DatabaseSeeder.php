<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed bawaan: akun, role, kategori, skill, jasa, portofolio, voucher, log admin, dan moderasi.
     * Daftar request jasa, pesanan, dan pembayaran sengaja dibiarkan kosong agar
     * alur pemesanan bisa dicoba dari awal. Untuk demo dengan data transaksi lengkap:
     *   php artisan migrate:fresh --seeder=DemoSeeder
     * Data contoh transaksi juga bisa diisi satu per satu:
     *   php artisan db:seed --class=ServiceRequestSeeder   (PBI-10)
     *   php artisan db:seed --class=OrderSeeder            (PBI-11)
     *   php artisan db:seed --class=PaymentSeeder          (PBI-13)
     *   php artisan db:seed --class=NegotiationSeeder      (PBI-12, butuh pesanan berjalan yang belum dibayar)
     *   php artisan db:seed --class=ReviewSeeder           (PBI-16, butuh pesanan Selesai)
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            ServiceCategorySeeder::class,
            SkillSeeder::class,
            ServiceSeeder::class,
            PortfolioSeeder::class,
            VoucherSeeder::class,
            FavoriteSeeder::class,
            SavedSearchSeeder::class,
            ReportSeeder::class,          // PBI-18
            AdminLogSeeder::class,        // PBI-03
            ModerasiKontenSeeder::class,  // PBI-03
        ]);
    }
}
