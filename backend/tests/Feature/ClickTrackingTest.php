<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClickLog;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Store;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClickTrackingTest extends TestCase
{
    use DatabaseTransactions;

    /** Same real-MySQL setup as UpdateProfileTest — see its docblock. */
    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'price_comparison'] as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        parent::setUp();
    }

    private function makePrice(string $productUrl): ProductPrice
    {
        $category = Category::create(['name' => 'Test Category', 'slug' => 'test-category-'.Str::random(6), 'is_active' => true]);
        $product = Product::create([
            'name' => 'Test Product',
            'slug' => 'test-product-'.Str::random(6),
            'category_id' => $category->id,
            'brand' => 'TestBrand',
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

        return ProductPrice::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'currency_id' => $currency->id,
            'price' => 1000,
            'product_url' => $productUrl,
            'stock_status' => 'in_stock',
            'condition' => 'new',
            'is_available' => true,
            'last_checked_at' => now(),
        ]);
    }

    public function test_redirect_logs_click_and_redirects_with_ref_param(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook');

        $response = $this->get("/go/{$price->id}");

        $response->assertRedirect('https://teststore.test/product/macbook?ref=peshoj');

        $this->assertDatabaseHas('click_logs', [
            'product_price_id' => $price->id,
            'product_id' => $price->product_id,
            'store_id' => $price->store_id,
        ]);
    }

    public function test_redirect_appends_ref_with_ampersand_when_url_has_query_params(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook?variant=silver');

        $response = $this->get("/go/{$price->id}");

        $response->assertRedirect('https://teststore.test/product/macbook?variant=silver&ref=peshoj');
    }

    public function test_redirect_sets_tracking_cookie_matching_the_logged_click(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook');

        $response = $this->get("/go/{$price->id}");

        $cookie = $response->headers->getCookies()[0] ?? null;
        $this->assertNotNull($cookie);
        $this->assertSame('peshoj_click_id', $cookie->getName());

        // Laravel's EncryptCookies middleware encrypts outgoing cookie
        // values automatically, prefixed with an HMAC — decrypt and strip
        // the prefix to get the plain click_token back.
        $clickToken = CookieValuePrefix::remove(Crypt::decryptString((string) $cookie->getValue()));

        $this->assertDatabaseHas('click_logs', [
            'click_token' => $clickToken,
            'product_price_id' => $price->id,
        ]);
    }

    public function test_redirect_404s_for_unknown_price(): void
    {
        $response = $this->get('/go/999999999');

        $response->assertNotFound();
    }

    public function test_conversion_marks_matching_click_converted(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook');
        $click = ClickLog::create([
            'click_token' => (string) Str::uuid(),
            'product_price_id' => $price->id,
            'product_id' => $price->product_id,
            'store_id' => $price->store_id,
        ]);

        $response = $this->withCookie('peshoj_click_id', $click->click_token)->get('/conversion');

        $response->assertSuccessful();
        $this->assertNotNull($click->fresh()->converted_at);
    }

    public function test_conversion_captures_optional_value_and_order_id(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook');
        $click = ClickLog::create([
            'click_token' => (string) Str::uuid(),
            'product_price_id' => $price->id,
            'product_id' => $price->product_id,
            'store_id' => $price->store_id,
        ]);

        $this->withCookie('peshoj_click_id', $click->click_token)
            ->get('/conversion?value=99.90&order_id=ORDER-123')
            ->assertSuccessful();

        $click->refresh();
        $this->assertSame('99.90', (string) $click->conversion_value);
        $this->assertSame('ORDER-123', $click->order_id);
    }

    public function test_conversion_ignores_non_numeric_value(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook');
        $click = ClickLog::create([
            'click_token' => (string) Str::uuid(),
            'product_price_id' => $price->id,
            'product_id' => $price->product_id,
            'store_id' => $price->store_id,
        ]);

        $this->withCookie('peshoj_click_id', $click->click_token)
            ->get('/conversion?value=not-a-number')
            ->assertSuccessful();

        $this->assertNull($click->fresh()->conversion_value);
    }

    public function test_conversion_without_cookie_does_not_error_and_touches_nothing(): void
    {
        $response = $this->get('/conversion');

        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'image/gif');
    }

    public function test_conversion_with_unknown_click_token_does_not_error(): void
    {
        $response = $this->withCookie('peshoj_click_id', (string) Str::uuid())->get('/conversion');

        $response->assertSuccessful();
    }

    public function test_conversion_does_not_overwrite_an_already_converted_click(): void
    {
        $price = $this->makePrice('https://teststore.test/product/macbook');
        $firstConversionTime = now()->subDay();
        $click = ClickLog::create([
            'click_token' => (string) Str::uuid(),
            'product_price_id' => $price->id,
            'product_id' => $price->product_id,
            'store_id' => $price->store_id,
            'converted_at' => $firstConversionTime,
            'order_id' => 'ORIGINAL-ORDER',
        ]);

        $this->withCookie('peshoj_click_id', $click->click_token)
            ->get('/conversion?order_id=DUPLICATE-FIRE')
            ->assertSuccessful();

        $click->refresh();
        $this->assertSame('ORIGINAL-ORDER', $click->order_id);
        // MySQL's timestamp column truncates to whole seconds, while
        // $firstConversionTime retains PHP's microsecond precision.
        $this->assertSame($firstConversionTime->timestamp, $click->converted_at->timestamp);
    }
}
