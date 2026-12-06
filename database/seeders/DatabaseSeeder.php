<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(DemoDataSeeder::class);

        $adminEmail = config('vokaswarga.admin.email');
        $adminPassword = config('vokaswarga.admin.password');

        if ($adminEmail && $adminPassword) {
            User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => config('vokaswarga.admin.name'),
                    'password' => Hash::make($adminPassword),
                    'role' => 'admin',
                    'domicile' => 'Desa Telukagung, Indramayu',
                ],
            );
        }
    }
}
