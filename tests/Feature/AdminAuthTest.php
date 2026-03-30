<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_sanctum_token(): void
    {
        User::query()->create([
            'username' => 'admin',
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'admin123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);

        $this->postJson('/api/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'user']);
    }
}
