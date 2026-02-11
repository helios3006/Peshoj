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
        $products = Product::all();

        // Product image URLs from Unsplash (tech products)
        $imageUrls = [
            // Laptops
            'https://images.unsplash.com/photo-1517336714731-489689fd1ca8',
            'https://images.unsplash.com/photo-1496181133206-80ce9b88a853',
            'https://images.unsplash.com/photo-1484788984921-03950022c9ef',
            // Phones
            'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9',
            'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd',
            'https://images.unsplash.com/photo-1598327105666-5b89351aff97',
            // Headphones
            'https://images.unsplash.com/photo-1505740420928-5e560c06d30e',
            'https://images.unsplash.com/photo-1484704849700-f032a568e944',
            // Shoes
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff',
            'https://images.unsplash.com/photo-1606107557195-0e29a4b5b4aa',
            // Watches
            'https://images.unsplash.com/photo-1523275335684-37898b6baf30',
            'https://images.unsplash.com/photo-1524592094714-0f0654e20314',
            // TVs/Monitors
            'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1',
            'https://images.unsplash.com/photo-1593359863503-7f79d7e46509',
            // Cameras
            'https://images.unsplash.com/photo-1516035069371-29a1b244cc32',
            'https://images.unsplash.com/photo-1502920917128-1aa500764cbd',
            // Tablets
            'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0',
            'https://images.unsplash.com/photo-1585790050230-5dd28404f629',
            // Smart home devices
            'https://images.unsplash.com/photo-1558089687-f282ffcbc126',
            'https://images.unsplash.com/photo-1545259741-2ea3ebf61fa3',
        ];

        foreach ($products as $index => $product) {
            // Primary image
            ProductImage::create([
                'product_id' => $product->id,
                'url' => $imageUrls[$index % count($imageUrls)] . '?w=800&q=80',
                'alt_text' => $product->name,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            // Add 2-3 additional images per product
            $additionalImages = rand(2, 3);
            for ($i = 1; $i <= $additionalImages; $i++) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $imageUrls[($index + $i) % count($imageUrls)] . '?w=800&q=80',
                    'alt_text' => $product->name . ' - Image ' . ($i + 1),
                    'is_primary' => false,
                    'sort_order' => $i + 1,
                ]);
            }
        }
    }
}
