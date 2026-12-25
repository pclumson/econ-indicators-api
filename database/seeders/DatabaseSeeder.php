<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(IndicatorSeeder::class);

        // A known password must never reach a real deployment.
        if (app()->environment('local', 'testing')) {
            User::firstOrCreate(
                ['email' => 'demo@example.com'],
                ['name' => 'Demo User', 'password' => 'password'],
            );
        }
    }
}
