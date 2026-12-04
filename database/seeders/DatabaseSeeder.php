<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // pemilik platform SaaS (tanpa toko) → /admin/toko
        User::factory()->superadmin()->create(['name' => 'Admin Platform', 'email' => 'admin@laundry.test']);

        // toko demo: owner + data awal (layanan, parfum, metode, kategori, bahan), trial
        $toko = Pengaturan::daftar(
            ['nama_toko' => 'Laundry Demo', 'no_hp' => '081200000000'],
            ['name' => 'Owner Laundry', 'email' => 'owner@laundry.test', 'password' => 'password'],
        );

        Pengaturan::pakai($toko);
        User::factory()->create(['name' => 'Kasir Laundry', 'email' => 'kasir@laundry.test']);
        User::factory()->kurir()->create(['name' => 'Kurir Laundry', 'email' => 'kurir@laundry.test']);
    }
}
