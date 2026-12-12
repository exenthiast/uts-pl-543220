<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_seed_password_cannot_modify_existing_users_or_add_books(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);
        $originalHash = $user->password;
        config(['seeding.demo_user_password' => null]);

        try {
            $this->seed();
            $this->fail('Seeding must require an explicitly configured password.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Set DEMO_USER_PASSWORD before running database seeders.',
                $exception->getMessage()
            );
        }

        $this->assertSame($originalHash, $user->fresh()->password);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_seeder_uses_the_configured_password_and_keeps_sample_books(): void
    {
        $password = Str::password(32);
        config(['seeding.demo_user_password' => $password]);

        $this->seed();

        $user = User::where('email', 'admin@example.com')->sole();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('books', 3);
    }
}
