<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(ScoreRuleSeeder::class);

        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Platform Administrator',
                'email' => 'admin@mobility-platform.test',
                'password' => 'admin123',
                'role' => UserRole::Admin->value,
                'is_active' => true,
            ],
        );
    }
}
