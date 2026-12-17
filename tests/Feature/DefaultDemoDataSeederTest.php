<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DefaultDemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_creates_only_the_configured_admin_account(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config([
            'app.admin_email' => 'deploy-admin@example.com',
            'app.admin_password' => 'UniqueProductionPassword123!',
        ]);

        $this->artisan('db:seed', ['--force' => true]);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'email' => 'deploy-admin@example.com',
            'role' => 'admin',
        ]);
        $this->assertTrue(Hash::check(
            'UniqueProductionPassword123!',
            User::where('email', 'deploy-admin@example.com')->firstOrFail()->password,
        ));
    }

    public function test_production_seed_does_not_create_an_admin_without_a_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['app.admin_password' => null]);

        $this->artisan('db:seed', ['--force' => true]);

        $this->assertDatabaseCount('users', 0);
    }
}
