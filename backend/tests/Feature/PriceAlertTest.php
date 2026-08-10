<?php

namespace Tests\Feature;

use App\Console\Commands\CheckPriceAlerts;
use App\Models\Category;
use App\Models\Currency;
use App\Models\PriceAlert;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PriceAlertTest extends TestCase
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

    private function makeProductWithPrice(float $price): Product
    {
        $category = Category::create(['name' => 'Test Category', 'slug' => 'test-category-'.Str::random(6), 'is_active' => true]);
        $product = Product::create([
            'name' => 'Test Product',
            'slug' => 'test-product-'.Str::random(6),
            'category_id' => $category->id,
            'is_active' => true,
            'view_count' => 0,
        ]);
        $store = Store::create([
            'name' => 'Test Store',
            'slug' => 'test-store-'.Str::random(6),
            'website_url' => 'https://teststore.test',
            'is_active' => true,
        ]);
        $currency = Currency::firstOrCreate(['code' => 'ALL'], ['name' => 'Albanian Lek', 'symbol' => 'L', 'exchange_rate' => 1, 'is_active' => true]);

        ProductPrice::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'currency_id' => $currency->id,
            'price' => $price,
            'product_url' => 'https://teststore.test/product',
            'stock_status' => 'in_stock',
            'condition' => 'new',
            'is_available' => true,
            'last_checked_at' => now(),
        ]);

        return $product;
    }

    public function test_creates_target_price_alert(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);

        $response = $this->actingAs($user)->postJson('/api/price-alerts', [
            'product_id' => $product->id,
            'alert_type' => 'target_price',
            'target_price' => 8000,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.alert_type', 'target_price');
        $response->assertJsonPath('data.target_price', '8000.00');
        $response->assertJsonPath('data.starting_price', '10000.00');

        $this->assertDatabaseHas('price_alerts', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'alert_type' => 'target_price',
        ]);
    }

    public function test_creates_price_drop_alert_with_computed_initial_threshold(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);

        $response = $this->actingAs($user)->postJson('/api/price-alerts', [
            'product_id' => $product->id,
            'alert_type' => 'price_drop',
            'min_price_reduction' => 500,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.alert_type', 'price_drop');
        $response->assertJsonPath('data.min_price_reduction', '500.00');
        $response->assertJsonPath('data.starting_price', '10000.00');
        // Initial threshold = current price (10000) - min reduction (500)
        $response->assertJsonPath('data.target_price', '9500.00');
    }

    public function test_price_drop_alert_requires_min_price_reduction(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);

        $response = $this->actingAs($user)->postJson('/api/price-alerts', [
            'product_id' => $product->id,
            'alert_type' => 'price_drop',
        ]);

        $response->assertStatus(422);
    }

    public function test_target_price_alert_requires_target_price(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);

        $response = $this->actingAs($user)->postJson('/api/price-alerts', [
            'product_id' => $product->id,
            'alert_type' => 'target_price',
        ]);

        $response->assertStatus(422);
    }

    public function test_update_changes_target_price(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'alert_type' => 'target_price',
            'target_price' => 8000,
            'starting_price' => 10000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->putJson("/api/price-alerts/{$alert->id}", [
            'alert_type' => 'target_price',
            'target_price' => 7000,
        ]);

        $response->assertSuccessful();
        $response->assertJsonPath('data.target_price', '7000.00');
        $this->assertSame('7000.00', (string) $alert->fresh()->target_price);
    }

    public function test_update_reactivates_a_previously_triggered_alert(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'alert_type' => 'target_price',
            'target_price' => 8000,
            'starting_price' => 10000,
            'is_active' => false,
            'is_triggered' => true,
            'triggered_at' => now(),
        ]);

        $response = $this->actingAs($user)->putJson("/api/price-alerts/{$alert->id}", [
            'alert_type' => 'target_price',
            'target_price' => 7000,
        ]);

        $response->assertSuccessful();
        $fresh = $alert->fresh();
        $this->assertTrue($fresh->is_active);
        $this->assertFalse($fresh->is_triggered);
    }

    public function test_update_switches_mode_from_target_price_to_price_drop(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'alert_type' => 'target_price',
            'target_price' => 8000,
            'starting_price' => 10000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->putJson("/api/price-alerts/{$alert->id}", [
            'alert_type' => 'price_drop',
            'min_price_reduction' => 300,
        ]);

        $response->assertSuccessful();
        $response->assertJsonPath('data.alert_type', 'price_drop');
        // Recomputed threshold = current price (10000) - min reduction (300)
        $response->assertJsonPath('data.target_price', '9700.00');
    }

    public function test_update_rejects_other_users_alert(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $product = $this->makeProductWithPrice(10000);
        $alert = PriceAlert::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'alert_type' => 'target_price',
            'target_price' => 8000,
            'starting_price' => 10000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/price-alerts/{$alert->id}", [
            'alert_type' => 'target_price',
            'target_price' => 7000,
        ]);

        $response->assertNotFound();
    }

    public function test_check_command_deactivates_target_price_alert_once_hit(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(7000);
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'alert_type' => 'target_price',
            'condition' => 'below_or_equal',
            'target_price' => 8000,
            'starting_price' => 10000,
            'is_active' => true,
        ]);

        $this->artisan(CheckPriceAlerts::class)->assertSuccessful();

        $fresh = $alert->fresh();
        $this->assertFalse($fresh->is_active);
        $this->assertTrue($fresh->is_triggered);
    }

    public function test_check_command_keeps_price_drop_alert_active_and_recomputes_threshold(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $product = $this->makeProductWithPrice(9500);
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'alert_type' => 'price_drop',
            'condition' => 'below_or_equal',
            'target_price' => 9500, // threshold: current price already at/below it
            'min_price_reduction' => 500,
            'starting_price' => 10000,
            'is_active' => true,
        ]);

        $this->artisan(CheckPriceAlerts::class)->assertSuccessful();

        $fresh = $alert->fresh();
        $this->assertTrue($fresh->is_active);
        $this->assertFalse($fresh->is_triggered);
        // New threshold = 9500 (price that fired) - 500 (min reduction) = 9000
        $this->assertSame('9000.00', (string) $fresh->target_price);
    }
}
