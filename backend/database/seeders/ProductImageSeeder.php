<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;

class ProductImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Generating product images...');

        // Brand-specific phone images from Unsplash
        $phoneImages = [
            // iPhone images
            'Apple' => [
                'https://images.unsplash.com/photo-1592286927505-f6c1c4fdabd8', // iPhone black
                'https://images.unsplash.com/photo-1598327105666-5b89351aff97', // iPhone white
                'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5', // iPhone multiple
                'https://images.unsplash.com/photo-1556656793-08538906a9f8', // iPhone Pro
                'https://images.unsplash.com/photo-1605236453806-6ff36851218e', // iPhone 12
            ],
            // Samsung phones
            'Samsung' => [
                'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c', // Galaxy S21
                'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9', // Samsung phone
                'https://images.unsplash.com/photo-1585060544812-6b45742d762f', // Samsung device
                'https://images.unsplash.com/photo-1583573407623-e07d90c25f78', // Galaxy
            ],
            // Google Pixel
            'Google' => [
                'https://images.unsplash.com/photo-1598618443855-232ee0f819f1', // Pixel phone
                'https://images.unsplash.com/photo-1607936854279-55e8f4497e7b', // Google Pixel
                'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd', // Android phone
            ],
            // Other brands
            'OnePlus' => [
                'https://images.unsplash.com/photo-1574944985070-8f3ebc6b79d2', // Modern smartphone
                'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9', // Generic phone
            ],
            'Xiaomi' => [
                'https://images.unsplash.com/photo-1574944985070-8f3ebc6b79d2', // Modern smartphone
                'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd', // Android phone
            ],
        ];

        // Laptop images by brand
        $laptopImages = [
            'Apple' => [
                'https://images.unsplash.com/photo-1517336714731-489689fd1ca8', // MacBook Pro
                'https://images.unsplash.com/photo-1496181133206-80ce9b88a853', // MacBook on desk
                'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9', // MacBook Air
                'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed', // MacBook workspace
            ],
            'Dell' => [
                'https://images.unsplash.com/photo-1593642632823-8f785ba67e45', // Dell laptop
                'https://images.unsplash.com/photo-1587202372634-32705e3bf49c', // Modern laptop
                'https://images.unsplash.com/photo-1484788984921-03950022c9ef', // Laptop side view
            ],
            'HP' => [
                'https://images.unsplash.com/photo-1541807084-5c52b6b3adef', // HP laptop
                'https://images.unsplash.com/photo-1484788984921-03950022c9ef', // Modern laptop
            ],
            'Lenovo' => [
                'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed', // ThinkPad style
                'https://images.unsplash.com/photo-1593642632823-8f785ba67e45', // Business laptop
            ],
            'ASUS' => [
                'https://images.unsplash.com/photo-1603302576837-37561b2e2302', // Gaming laptop
                'https://images.unsplash.com/photo-1593642632823-8f785ba67e45', // Modern laptop
            ],
        ];

        // Generic tech images for additional product photos
        $genericTechImages = [
            'https://images.unsplash.com/photo-1505740420928-5e560c06d30e', // Headphones
            'https://images.unsplash.com/photo-1572375992501-4b0892d50c69', // Tech on desk
            'https://images.unsplash.com/photo-1550009158-9ebf69173e03', // Phone detail
            'https://images.unsplash.com/photo-1593642632823-8f785ba67e45', // Laptop detail
            'https://images.unsplash.com/photo-1487058792275-0ad4aaf24ca7', // Workspace
        ];

        $products = Product::with('category')->get();
        $processedCount = 0;

        foreach ($products as $product) {
            $brand = $product->brand ?? 'Generic';
            $categorySlug = $product->category->slug ?? '';

            // Determine which image set to use based on product type
            if (str_contains($categorySlug, 'smartphone') || str_contains($categorySlug, 'phone')) {
                $imageSet = $phoneImages[$brand] ?? $phoneImages['OnePlus'];
            } elseif (str_contains($categorySlug, 'laptop') || str_contains($categorySlug, 'computer')) {
                $imageSet = $laptopImages[$brand] ?? $laptopImages['Dell'];
            } else {
                $imageSet = $genericTechImages;
            }

            // Primary image
            $primaryImage = $imageSet[array_rand($imageSet)];
            ProductImage::create([
                'product_id' => $product->id,
                'url' => $primaryImage.'?w=800&q=80',
                'alt_text' => $product->name,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            // Add 2-3 additional images per product
            $additionalImages = rand(2, 3);
            for ($i = 1; $i <= $additionalImages; $i++) {
                $additionalImage = $imageSet[array_rand($imageSet)];
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $additionalImage.'?w=800&q=80&angle='.($i * 30),
                    'alt_text' => $product->name.' - View '.($i + 1),
                    'is_primary' => false,
                    'sort_order' => $i + 1,
                ]);
            }

            $processedCount++;
            if ($processedCount % 1000 === 0) {
                $this->command->info("  Processed {$processedCount} products...");
            }
        }

        $this->command->info("Product images seeded successfully! Total: {$processedCount} products");
    }
}
