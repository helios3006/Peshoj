<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSlugRedirect;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductSlugRedirectTest extends TestCase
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

    public function test_show_resolves_product_via_retired_slug(): void
    {
        $token = Str::random(8);
        $category = Category::create(['name' => 'Telefona Test', 'slug' => 'telefona-test-'.Str::random(6), 'is_active' => true]);
        $product = Product::create([
            'name' => "SAMSUNG S25 ULTRA {$token}",
            'slug' => Str::slug("SAMSUNG S25 ULTRA {$token}"),
            'category_id' => $category->id,
            'brand' => 'Samsung',
            'is_active' => true,
            'view_count' => 0,
        ]);
        $oldSlug = Str::slug("SAMSUNG S25 ULTRA {$token} USED");
        ProductSlugRedirect::create([
            'old_slug' => $oldSlug,
            'product_id' => $product->id,
        ]);

        $response = $this->getJson("/api/products/{$oldSlug}");

        $response->assertSuccessful();
        $this->assertSame($product->id, $response->json('data.id'));
        // The response always carries the CURRENT canonical slug, even
        // when reached via a retired one — the frontend uses this to
        // issue a proper redirect to the new URL.
        $this->assertSame($product->slug, $response->json('data.slug'));
    }

    public function test_show_404s_when_neither_slug_nor_redirect_exists(): void
    {
        $response = $this->getJson('/api/products/does-not-exist-'.Str::random(12));

        $response->assertNotFound();
    }
}
