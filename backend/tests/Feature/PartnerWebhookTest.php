<?php

namespace Tests\Feature;

use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Store;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PartnerWebhookTest extends TestCase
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

    private function makeStore(string $secret = 'test-webhook-secret'): Store
    {
        return Store::create([
            'name' => 'Partner Store',
            'slug' => 'partner-store-'.Str::random(6),
            'website_url' => 'https://partner.test',
            'is_active' => true,
            'integration_type' => 'api_webhook',
            'webhook_secret' => $secret,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postSigned(Store $store, array $payload, string $secret = 'test-webhook-secret'): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);
        $signature = hash_hmac('sha256', $body, $secret);

        return $this->call(
            'POST',
            "/api/webhooks/stores/{$store->slug}/prices",
            server: ['HTTP_X-Partner-Signature' => $signature, 'CONTENT_TYPE' => 'application/json'],
            content: $body,
        );
    }

    private function samplePayload(): array
    {
        return [
            'items' => [
                [
                    'sku' => 'PARTNER-SKU-1',
                    'title' => 'Test Partner Phone 128GB',
                    'price' => 99999.00,
                    'original_price' => 109999.00,
                    'currency' => 'ALL',
                    'product_url' => 'https://partner.test/products/1',
                    'category_slug' => 'telefona',
                    'brand' => 'TestBrand',
                    'stock_status' => 'in_stock',
                ],
            ],
        ];
    }

    public function test_rejects_request_with_missing_signature(): void
    {
        $store = $this->makeStore();

        $response = $this->postJson("/api/webhooks/stores/{$store->slug}/prices", $this->samplePayload());

        $response->assertUnauthorized();
    }

    public function test_rejects_request_with_wrong_signature(): void
    {
        $store = $this->makeStore();

        $response = $this->postSigned($store, $this->samplePayload(), secret: 'wrong-secret');

        $response->assertUnauthorized();
    }

    public function test_rejects_unknown_store_slug(): void
    {
        $response = $this->postJson('/api/webhooks/stores/does-not-exist/prices', $this->samplePayload());

        $response->assertNotFound();
    }

    public function test_valid_webhook_creates_product_and_price(): void
    {
        $store = $this->makeStore();

        $response = $this->postSigned($store, $this->samplePayload());

        $response->assertSuccessful();
        $response->assertJson(['status' => 'ok', 'inserted' => 1, 'updated' => 0, 'skipped' => 0]);

        $product = Product::where('slug', 'test-partner-phone-128gb')->first();
        $this->assertNotNull($product);

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'store_id' => $store->id,
            'price' => '99999.00',
            'product_url' => 'https://partner.test/products/1',
        ]);
    }

    public function test_repeat_webhook_with_changed_price_updates_and_records_history(): void
    {
        $store = $this->makeStore();

        $this->postSigned($store, $this->samplePayload())->assertSuccessful();

        $changed = $this->samplePayload();
        $changed['items'][0]['price'] = 89999.00;

        $response = $this->postSigned($store, $changed);

        $response->assertSuccessful();
        $response->assertJson(['status' => 'ok', 'inserted' => 0, 'updated' => 1, 'skipped' => 0]);

        $price = ProductPrice::where('store_id', $store->id)->first();
        $this->assertNotNull($price);
        $this->assertSame('89999.00', (string) $price->price);

        $this->assertDatabaseHas('price_histories', [
            'product_price_id' => $price->id,
            'price' => '89999.00',
        ]);
    }

    public function test_repeat_webhook_with_unchanged_price_does_not_record_history(): void
    {
        $store = $this->makeStore();

        $this->postSigned($store, $this->samplePayload())->assertSuccessful();
        $this->postSigned($store, $this->samplePayload())->assertSuccessful();

        $price = ProductPrice::where('store_id', $store->id)->first();
        $this->assertNotNull($price);
        $this->assertSame(0, PriceHistory::where('product_price_id', $price->id)->count());
    }

    public function test_rejects_payload_missing_required_fields(): void
    {
        $store = $this->makeStore();

        $response = $this->postSigned($store, ['items' => [['sku' => 'ONLY-SKU']]]);

        $response->assertStatus(422);
    }
}
