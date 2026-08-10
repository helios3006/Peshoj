<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSlugRedirect;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegenerateProductSlugsTest extends TestCase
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

    private function makeProduct(Category $category, string $name): Product
    {
        return Product::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'category_id' => $category->id,
            'brand' => 'Samsung',
            'is_active' => true,
            'view_count' => 0,
        ]);
    }

    public function test_dry_run_does_not_write_changes(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $token = Str::random(8);
        $product = $this->makeProduct($category, "SAMSUNG S25 ULTRA {$token} (USED)");
        $originalSlug = $product->slug;

        $this->artisan('products:regenerate-slugs', ['--category' => $category->slug])
            ->assertSuccessful();

        $this->assertSame($originalSlug, $product->fresh()->slug);
        $this->assertDatabaseMissing('product_slug_redirects', ['old_slug' => $originalSlug]);
    }

    public function test_force_regenerates_slug_and_records_redirect(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $token = Str::random(8);
        $product = $this->makeProduct($category, "SAMSUNG S25 ULTRA {$token} (USED)");
        $oldSlug = $product->slug;
        $expectedNewSlug = Str::slug("SAMSUNG S25 ULTRA {$token}");

        $this->artisan('products:regenerate-slugs', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $product->refresh();
        $this->assertSame($expectedNewSlug, $product->slug);

        $redirect = ProductSlugRedirect::where('old_slug', $oldSlug)->first();
        $this->assertNotNull($redirect);
        $this->assertSame($product->id, $redirect->product_id);
    }

    public function test_does_not_touch_products_without_a_condition_marker(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $token = Str::random(8);
        $product = $this->makeProduct($category, "Samsung Galaxy S25 Ultra {$token} 512GB Black");
        $originalSlug = $product->slug;

        $this->artisan('products:regenerate-slugs', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertSame($originalSlug, $product->fresh()->slug);
        $this->assertDatabaseMissing('product_slug_redirects', ['old_slug' => $originalSlug]);
    }

    public function test_disambiguates_new_slug_on_collision(): void
    {
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $token = Str::random(8);
        // Already occupies the slug that "SAMSUNG S25 ULTRA {token} (USED)"
        // would naturally regenerate to.
        $this->makeProduct($category, "Samsung S25 Ultra {$token}");
        $product = $this->makeProduct($category, "SAMSUNG S25 ULTRA {$token} (USED)");
        $expectedBase = Str::slug("SAMSUNG S25 ULTRA {$token}");

        $this->artisan('products:regenerate-slugs', ['--category' => $category->slug, '--force' => true])
            ->assertSuccessful();

        $this->assertSame("{$expectedBase}-2", $product->fresh()->slug);
    }
}
