<?php

namespace Database\Seeders;

use App\Models\AdminLog;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

/**
 * AdminLogSeeder – PBI-03 Manajemen Log Admin (FR-09).
 * Contoh jejak aksi admin selama beberapa hari terakhir, agar halaman Log Admin
 * dan kartu Log Audit di dashboard admin bisa dicoba tanpa melakukan aksi manual.
 * Tidak menulis apa pun bila log sudah ada.
 */
class AdminLogSeeder extends Seeder
{
    public function run(): void
    {
        if (AdminLog::exists()) {
            return;
        }

        $admin = User::where('email', 'admin@skena.id')->first();
        if (! $admin) {
            $this->command?->warn('[AdminLogSeeder] Akun admin@skena.id belum ada – jalankan UserSeeder dulu.');

            return;
        }

        $student  = User::where('email', 'earliyanza@student.telkomuniversity.ac.id')->first();
        $pending  = User::where('email', 'anindya@student.telkomuniversity.ac.id')->first();
        $category = ServiceCategory::orderBy('id')->first();
        $voucher  = Voucher::orderBy('id')->first();

        $entries = [
            [9, 'kategori.tambah', 'Menambah kategori "' . ($category->nama_kategori ?? 'Desain') . '"', $category],
            [7, 'pengguna.verifikasi', 'Memverifikasi mahasiswa ' . ($student->name ?? 'Earliyanza') . ': Identitas mahasiswa dan KTM berhasil diverifikasi.', $student],
            [5, 'voucher.tambah', 'Menambah voucher ' . ($voucher->code ?? 'HEMAT10'), $voucher],
            [3, 'role.hak_akses', 'Mengubah hak akses role Freelancer Mahasiswa (+1 / −0)', null],
            [2, 'pengguna.ubah', 'Mengubah data ' . ($pending->name ?? 'Anindya Putri') . ' (phone)', $pending],
            [0, 'kategori.ubah', 'Mengubah kategori "' . ($category->nama_kategori ?? 'Desain') . '" (deskripsi diperbarui)', $category],
        ];

        foreach ($entries as [$daysAgo, $action, $description, $target]) {
            $at = now()->subDays($daysAgo)->setTime(9 + $daysAgo % 6, 15);
            $at = $at->min(now()); // entri hari ini tidak boleh berada di masa depan

            AdminLog::create([
                'admin_id'    => $admin->id,
                'action'      => $action,
                'description' => $description,
                'target_type' => $target ? class_basename($target) : null,
                'target_id'   => $target?->getKey(),
                'ip_address'  => '127.0.0.1',
                'user_agent'  => 'Seeder SKENA',
            ])->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }
    }
}
