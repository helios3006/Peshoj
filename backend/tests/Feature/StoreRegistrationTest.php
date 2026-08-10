<?php

namespace Tests\Feature;

use App\Models\StoreRegistration;
use App\Models\User;
use App\Notifications\StoreRegistrationSubmitted;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StoreRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    /** Same real-MySQL setup as ClickTrackingTest — see its docblock. */
    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'price_comparison'] as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        parent::setUp();
    }

    private function validPayload(): array
    {
        return [
            'store_name' => 'Test Store',
            'website_url' => 'https://teststore.test',
            'contact_name' => 'John Doe',
            'contact_email' => 'john@teststore.test',
            'contact_phone' => '+355691234567',
            'category' => 'Elektronike',
            'message' => 'We would like to list our products on Peshoj.',
        ];
    }

    public function test_submits_a_store_registration(): void
    {
        $response = $this->postJson('/api/store-registrations', $this->validPayload());

        $response->assertCreated();
        $response->assertJsonStructure(['message', 'id']);

        $this->assertDatabaseHas('store_registrations', [
            'store_name' => 'Test Store',
            'contact_email' => 'john@teststore.test',
            'status' => 'pending',
        ]);
    }

    public function test_accepts_submission_without_optional_fields(): void
    {
        $payload = $this->validPayload();
        unset($payload['contact_phone'], $payload['category'], $payload['message']);

        $response = $this->postJson('/api/store-registrations', $payload);

        $response->assertCreated();
    }

    public function test_rejects_missing_required_fields(): void
    {
        $response = $this->postJson('/api/store-registrations', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['store_name', 'website_url', 'contact_name', 'contact_email']);
    }

    public function test_rejects_invalid_email(): void
    {
        $payload = $this->validPayload();
        $payload['contact_email'] = 'not-an-email';

        $response = $this->postJson('/api/store-registrations', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['contact_email']);
    }

    public function test_returns_json_validation_errors_even_without_accept_header(): void
    {
        $response = $this->call('POST', '/api/store-registrations', [], [], [], [], null);

        $response->assertStatus(422);
        $this->assertJson($response->getContent());
    }

    public function test_new_registration_defaults_to_pending_status(): void
    {
        $this->postJson('/api/store-registrations', $this->validPayload())->assertCreated();

        $registration = StoreRegistration::latest('id')->first();
        $this->assertSame('pending', $registration->status->value);
    }

    public function test_notifies_admins_on_submission(): void
    {
        Notification::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $nonAdmin = User::factory()->create();

        $this->postJson('/api/store-registrations', $this->validPayload())->assertCreated();

        Notification::assertSentTo($admin, StoreRegistrationSubmitted::class);
        Notification::assertNotSentTo($nonAdmin, StoreRegistrationSubmitted::class);
    }
}
