<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_kpi_score_are_mass_assignable(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'kpi_score' => 42,
        ]);

        $this->assertSame('admin', $admin->role);
        $this->assertSame(42, $admin->kpi_score);
    }
}
