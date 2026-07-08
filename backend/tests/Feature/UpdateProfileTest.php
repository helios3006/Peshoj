<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * The dev DB already has the real schema migrated; the sqlite :memory: test
     * default can't be used here because several historical category migrations
     * assume data that only exists in the live dev DB (see project notes).
     *
     * Must be set before parent::setUp() boots the app — DatabaseTransactions
     * begins its transaction during that call, so a config() override applied
     * afterward is too late and leaves writes unwrapped against the real DB.
     */
    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'price_comparison'] as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        parent::setUp();
    }

    public function test_update_phone(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson('/api/user/phone', [
            'phone' => '+355691234567',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.phone', '+355691234567');
        $this->assertSame('+355691234567', $user->refresh()->phone);
    }

    public function test_update_email_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $bad = $this->actingAs($user)->putJson('/api/user/email', [
            'email' => 'new@example.com',
            'current_password' => 'wrong-password',
        ]);
        $bad->assertStatus(422);

        $good = $this->actingAs($user)->putJson('/api/user/email', [
            'email' => 'new@example.com',
            'current_password' => 'old-password',
        ]);
        $good->assertOk();
        $good->assertJsonPath('data.email', 'new@example.com');
        $this->assertSame('new@example.com', $user->refresh()->email);
    }

    public function test_update_email_rejects_duplicate(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $response = $this->actingAs($user)->putJson('/api/user/email', [
            'email' => 'taken@example.com',
            'current_password' => 'old-password',
        ]);

        $response->assertStatus(422);
    }

    public function test_update_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $bad = $this->actingAs($user)->putJson('/api/user/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);
        $bad->assertStatus(422);

        $good = $this->actingAs($user)->putJson('/api/user/password', [
            'current_password' => 'old-password',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);
        $good->assertOk();
        $this->assertTrue(Hash::check('new-password123', $user->refresh()->password));
    }

    public function test_update_password_requires_confirmation_match(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $response = $this->actingAs($user)->putJson('/api/user/password', [
            'current_password' => 'old-password',
            'password' => 'new-password123',
            'password_confirmation' => 'does-not-match',
        ]);

        $response->assertStatus(422);
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->putJson('/api/user/phone', ['phone' => '123'])->assertStatus(401);
        $this->putJson('/api/user/email', ['email' => 'a@b.com', 'current_password' => 'x'])->assertStatus(401);
        $this->putJson('/api/user/password', ['current_password' => 'x', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])->assertStatus(401);
    }
}
