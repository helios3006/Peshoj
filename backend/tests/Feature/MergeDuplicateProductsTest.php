<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Currency;
use App\Models\PriceAlert;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPrice;
use App\Models\ProductReview;
use App\Models\Store;
use App\Models\User;
use App\Models\UserWatchlist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class MergeDuplicateProductsTest extends TestCase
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

    private function makeProduct(Category $category, string $name, string $brand = 'Samsung'): Product
    {
        return Product::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(6),
            'category_id' => $category->id,
            'brand' => $brand,
            'is_active' => true,
            'view_count' => 0,
        ]);
    }

    private function makeStore(string $name): Store
    {
        return Store::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(6),
            'website_url' => 'https://'.Str::slug($name).'.test',
            'is_active' => true,
        ]);
    }

    private function makePrice(Product $product, Store $store, Currency $currency, float $price, ?\DateTimeInterface $lastCheckedAt = null): ProductPrice
    {
        return ProductPrice::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'currency_id' => $currency->id,
            'price' => $price,
            'product_url' => 'https://example.test/'.Str::random(8),
            'stock_status' => 'in_stock',
            'condition' => 'new',
            'is_available' => true,
            'last_checked_at' => $lastCheckedAt ?? now(),
        ]);
    }

    public function test_dry_run_does_not_write_changes(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $canonical = $this->makeProduct($category, 'Samsung Galaxy S25 Ultra 6.9" Dynamic AMOLED 2 512GB Titanium Gray');
        $duplicate = $this->makeProduct($category, 'CELULAR Samsung Galaxy S25 Ultra 512GB');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $canonical->id]);
        $this->assertDatabaseHas('products', ['id' => $duplicate->id]);
    }

    public function test_force_merges_duplicate_and_reassigns_related_rows(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $currency = Currency::firstOrCreate(['code' => 'ALL'], ['name' => 'Albanian Lek', 'symbol' => 'L', 'exchange_rate' => 1, 'is_active' => true]);
        $storeA = $this->makeStore('Store A');
        $storeB = $this->makeStore('Store B');
        $user = User::factory()->create();

        $canonical = $this->makeProduct($category, 'Samsung Galaxy S25 Ultra 6.9" Dynamic AMOLED 2 512GB Titanium Gray');
        $duplicate = $this->makeProduct($category, 'CELULAR Samsung Galaxy S25 Ultra 512GB');

        $this->makePrice($canonical, $storeA, $currency, 67000);
        $duplicatePrice = $this->makePrice($duplicate, $storeB, $currency, 67500);

        $review = ProductReview::create([
            'user_id' => $user->id,
            'product_id' => $duplicate->id,
            'rating' => 5,
            'comment' => 'Great phone',
        ]);
        $watchlistEntry = UserWatchlist::create(['user_id' => $user->id, 'product_id' => $duplicate->id]);
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'product_id' => $duplicate->id,
            'target_price' => 60000,
            'condition' => 'below',
            'is_active' => true,
            'is_triggered' => false,
        ]);
        $image = ProductImage::create([
            'product_id' => $duplicate->id,
            'url' => 'https://example.test/image.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);
        $this->assertDatabaseHas('products', ['id' => $canonical->id]);

        $this->assertSame($canonical->id, $duplicatePrice->refresh()->product_id);
        $this->assertSame($canonical->id, $review->refresh()->product_id);
        $this->assertSame($canonical->id, $watchlistEntry->refresh()->product_id);
        $this->assertSame($canonical->id, $alert->refresh()->product_id);
        $this->assertSame($canonical->id, $image->refresh()->product_id);

        // Canonical now has both stores' prices — this is the whole point:
        // one product, many store prices, instead of two separate products.
        $this->assertSame(2, ProductPrice::where('product_id', $canonical->id)->count());
    }

    public function test_price_collision_on_same_store_keeps_more_recently_checked(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $currency = Currency::firstOrCreate(['code' => 'ALL'], ['name' => 'Albanian Lek', 'symbol' => 'L', 'exchange_rate' => 1, 'is_active' => true]);
        $store = $this->makeStore('Shared Store');

        $canonical = $this->makeProduct($category, 'Samsung Galaxy S25 Ultra 6.9" Dynamic AMOLED 2 512GB Titanium Gray');
        $duplicate = $this->makeProduct($category, 'CELULAR Samsung Galaxy S25 Ultra 512GB');

        // Both products already have a price from the SAME store — a real
        // collision on the (product_id, store_id) unique constraint once merged.
        $this->makePrice($canonical, $store, $currency, 67000, now()->subDay());
        $newerDuplicatePrice = $this->makePrice($duplicate, $store, $currency, 66000, now());

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);

        $remaining = ProductPrice::where('product_id', $canonical->id)->where('store_id', $store->id)->get();
        $this->assertCount(1, $remaining, 'exactly one price should survive the collision, not both');
        $this->assertSame(66000.0, (float) $remaining->first()->price, 'the more recently checked price should win');
        $this->assertSame($newerDuplicatePrice->id, $remaining->first()->id);
    }

    public function test_does_not_merge_different_generations(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $s24 = $this->makeProduct($category, 'Samsung Galaxy S24 Ultra 512GB Titanium Gray');
        $s25 = $this->makeProduct($category, 'Samsung Galaxy S25 Ultra 512GB Titanium Gray');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $s24->id]);
        $this->assertDatabaseHas('products', ['id' => $s25->id]);
    }

    public function test_does_not_merge_letter_only_model_codes(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $x = $this->makeProduct($category, 'CELULAR iPHONE X - 256GB', 'Apple');
        $xs = $this->makeProduct($category, 'CELULAR iPHONE XS - 256GB', 'Apple');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $x->id]);
        $this->assertDatabaseHas('products', ['id' => $xs->id]);
    }

    public function test_does_not_merge_different_models_sharing_memory_unit(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $nokia125 = $this->makeProduct($category, 'CELULAR NOKIA 125 - 4MB', 'Nokia');
        $nokia150 = $this->makeProduct($category, 'CELULAR NOKIA 150 - 4MB', 'Nokia');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $nokia125->id]);
        $this->assertDatabaseHas('products', ['id' => $nokia150->id]);
    }

    public function test_does_not_merge_different_generation_with_glued_storage_unit(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $mi15t = $this->makeProduct($category, 'Xiaomi 15T Pro 12/512GB Black', 'Xiaomi');
        $mi17t = $this->makeProduct($category, 'Xiaomi 17T Pro 12/512GB Black', 'Xiaomi');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $mi15t->id]);
        $this->assertDatabaseHas('products', ['id' => $mi17t->id]);
    }

    public function test_does_not_merge_different_compound_colors(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $deepBlue = $this->makeProduct($category, 'Xiaomi 17T Pro 12/512GB Deep Blue', 'Xiaomi');
        $deepViolet = $this->makeProduct($category, 'Xiaomi 17T Pro 12/512GB Deep Violet', 'Xiaomi');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $deepBlue->id]);
        $this->assertDatabaseHas('products', ['id' => $deepViolet->id]);
    }

    public function test_merges_same_compound_color(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $canonical = $this->makeProduct($category, 'Xiaomi 17T Pro 12/512GB Deep Blue', 'Xiaomi');
        $duplicate = $this->makeProduct($category, 'CELULAR Xiaomi 17T Pro 12/512GB Deep Blue', 'Xiaomi');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $canonical->id]);
        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);
    }

    public function test_does_not_merge_different_ram_via_shorthand(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $ram6 = $this->makeProduct($category, 'CELULAR SAMSUNG GALAXY A35 6/128 5G BLACK', 'Samsung');
        $ram8 = $this->makeProduct($category, 'CELULAR SAMSUNG GALAXY A35 8/128 5G BLACK/E', 'Samsung');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $ram6->id]);
        $this->assertDatabaseHas('products', ['id' => $ram8->id]);
    }

    public function test_does_not_merge_different_ram_with_glued_storage_unit(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $ram6 = $this->makeProduct($category, 'CELULAR IPHONE 12 PRO MAX - 6/128GB', 'Apple');
        $ram8 = $this->makeProduct($category, 'CELULAR IPHONE 12 PRO MAX - 8/128GB', 'Apple');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $ram6->id]);
        $this->assertDatabaseHas('products', ['id' => $ram8->id]);
    }

    public function test_does_not_merge_different_ram_via_standalone_tokens(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $ram4 = $this->makeProduct($category, 'Xiaomi Redmi 15C 4/256GB Midnight Black', 'Xiaomi');
        $ram8 = $this->makeProduct($category, 'Xiaomi Redmi 15C 8/256GB Midnight Black', 'Xiaomi');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $ram4->id]);
        $this->assertDatabaseHas('products', ['id' => $ram8->id]);
    }

    public function test_merges_when_ram_only_determinable_on_one_side(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $canonical = $this->makeProduct($category, 'Iphone 12 Pro Max 128GB Used', 'Apple');
        $duplicate = $this->makeProduct($category, 'CELULAR IPHONE 12 PRO MAX - 6/128GB', 'Apple');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $canonical->id]);
        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);
    }

    public function test_merges_products_with_blank_stored_brand_via_title_inference(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        // Neither product has a stored brand — a real gap left by stale
        // scraper data predating the title-based brand fallback.
        $canonical = $this->makeProduct($category, 'Samsung Galaxy S25 Ultra 512GB Titanium Gray', '');
        $duplicate = $this->makeProduct($category, 'CELULAR Samsung Galaxy S25 Ultra 512GB Titanium Gray', '');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $canonical->id]);
        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);
    }

    public function test_merges_and_self_heals_wrong_stored_brand(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $canonical = $this->makeProduct($category, 'Samsung Galaxy S25 Ultra 512GB Black', 'Samsung');
        // Stored brand is wrong (stale scrape) despite the title clearly
        // naming Samsung — the merge must still find this as a match, and
        // correct the stored value once it becomes/stays canonical.
        $duplicate = $this->makeProduct($category, 'CELULAR Samsung Galaxy S25 Ultra 512GB Black', 'Apple');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $canonical->id, 'brand' => 'Samsung']);
        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);
    }

    public function test_merges_terse_title_against_spec_dump_title(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        // Same phone, but one store's title is terse and the other is a
        // full spec dump — a plain character-similarity comparison of the
        // two full titles scores this well below threshold even though
        // every token in the short title is genuinely present in the long
        // one; token-set-ratio must still recognize it as a match.
        $canonical = $this->makeProduct($category, 'SAMSUNG S25 ULTRA (USED)', 'Samsung');
        $duplicate = $this->makeProduct(
            $category,
            'Samsung Galaxy S25 Ultra 6.9" Dynamic AMOLED 2X, Snapdragon 8 Elite, 12GB RAM, 200MP Quad Camera, 5000mAh',
            'Samsung'
        );

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $canonical->id]);
        $this->assertDatabaseMissing('products', ['id' => $duplicate->id]);
    }

    public function test_does_not_merge_glued_compound_colors(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $skyblue = $this->makeProduct($category, 'Samsung Galaxy S26 Ultra 256GB Skyblue', 'Samsung');
        $cobaltviolet = $this->makeProduct($category, 'Samsung Galaxy S26 Ultra 256GB Cobaltviolet', 'Samsung');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $skyblue->id]);
        $this->assertDatabaseHas('products', ['id' => $cobaltviolet->id]);
    }

    public function test_does_not_merge_underspecified_title_against_two_conflicting_colors(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        // A bare title with no color/storage info at all must not become a
        // magnet that absorbs multiple genuinely-different variants — that
        // would silently combine their distinct price data.
        $bare = $this->makeProduct($category, 'SAMSUNG S26 ULTRA', 'Samsung');
        $black = $this->makeProduct($category, 'Samsung Galaxy S26 Ultra 256GB Black', 'Samsung');
        $white = $this->makeProduct($category, 'Samsung Galaxy S26 Ultra 256GB White', 'Samsung');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        // At most one of the two colored variants may have merged into the
        // bare one — never both, since that would transitively conflate
        // two different colors into a single product.
        $survivingCount = Product::whereIn('id', [$bare->id, $black->id, $white->id])->count();
        $this->assertGreaterThanOrEqual(2, $survivingCount, 'both colors must not have merged into the same product');
    }

    public function test_does_not_merge_mint_and_navy(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        $navy = $this->makeProduct($category, 'Samsung Galaxy S25 128GB Navy', 'Samsung');
        $mint = $this->makeProduct($category, 'Samsung Galaxy S25 128GB Mint', 'Samsung');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $navy->id]);
        $this->assertDatabaseHas('products', ['id' => $mint->id]);
    }

    public function test_does_not_merge_blank_brand_products_with_no_detectable_title_brand(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);

        // Neither stored brand nor title names any known brand — must be
        // skipped entirely, not grouped into a giant no-brand bucket.
        $a = $this->makeProduct($category, 'Smartfon 512GB Black Model X99', '');
        $b = $this->makeProduct($category, 'CELULAR Smartfon 512GB Black Model X99', '');

        $this->artisan('products:merge-duplicates', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('products', ['id' => $a->id]);
        $this->assertDatabaseHas('products', ['id' => $b->id]);
    }
}
