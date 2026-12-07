<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AkunPenggunaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'bendahara@slbminibakti.sch.id'],
            ['name' => 'Bendahara', 'password' => Hash::make('admin123')]
        );
        $admin->syncRoles(['Admin Keuangan']);

        $pimpinan = User::updateOrCreate(
            ['email' => 'kepala@slbminibakti.sch.id'],
            ['name' => 'Kepsek', 'password' => Hash::make('admin1234')]
        );
        $pimpinan->syncRoles(['Pimpinan']);
    }
}
