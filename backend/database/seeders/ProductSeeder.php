<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get category IDs (assuming smartphones subcategory is id 7)
        $smartphoneCategory = DB::table('categories')->where('slug', 'smartphones')->first()->id ?? 2;
        $laptopCategory = DB::table('categories')->where('slug', 'laptops')->first()->id ?? 2;
        $headphonesCategory = DB::table('categories')->where('slug', 'headphones')->first()->id ?? 2;
        $shoesCategory = DB::table('categories')->where('slug', 'shoes')->first()->id ?? 4;

        DB::table('products')->insert([
            [
                'name' => 'iPhone 15 Pro',
                'slug' => 'iphone-15-pro',
                'description' => 'Latest flagship smartphone from Apple with A17 Pro chip and titanium design',
                'category_id' => $smartphoneCategory,
                'brand' => 'Apple',
                'model' => 'iPhone 15 Pro',
                'sku' => 'APPLE-IP15PRO',
                'specifications' => json_encode([
                    'screen_size' => '6.1 inch',
                    'processor' => 'A17 Pro',
                    'camera' => '48MP main',
                    'weight' => '187g',
                ]),
                'is_active' => true,
                'view_count' => 1523,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Samsung Galaxy S24 Ultra',
                'slug' => 'samsung-galaxy-s24-ultra',
                'description' => 'Premium Android smartphone with S Pen and AI features',
                'category_id' => $smartphoneCategory,
                'brand' => 'Samsung',
                'model' => 'Galaxy S24 Ultra',
                'sku' => 'SAMSUNG-S24U',
                'specifications' => json_encode([
                    'screen_size' => '6.8 inch',
                    'processor' => 'Snapdragon 8 Gen 3',
                    'camera' => '200MP main',
                    'weight' => '232g',
                ]),
                'is_active' => true,
                'view_count' => 987,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'MacBook Pro 14"',
                'slug' => 'macbook-pro-14',
                'description' => 'Professional laptop with M3 chip and stunning Liquid Retina XDR display',
                'category_id' => $laptopCategory,
                'brand' => 'Apple',
                'model' => 'MacBook Pro 14',
                'sku' => 'APPLE-MBP14',
                'specifications' => json_encode([
                    'screen_size' => '14.2 inch',
                    'processor' => 'Apple M3',
                    'ram' => 'Up to 128GB',
                    'weight' => '1.55kg',
                ]),
                'is_active' => true,
                'view_count' => 2341,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Sony WH-1000XM5',
                'slug' => 'sony-wh-1000xm5',
                'description' => 'Premium noise-cancelling wireless headphones',
                'category_id' => $headphonesCategory,
                'brand' => 'Sony',
                'model' => 'WH-1000XM5',
                'sku' => 'SONY-WH1000XM5',
                'specifications' => json_encode([
                    'type' => 'Over-ear',
                    'battery_life' => '30 hours',
                    'noise_cancellation' => 'Yes',
                    'weight' => '250g',
                ]),
                'is_active' => true,
                'view_count' => 756,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Nike Air Max 270',
                'slug' => 'nike-air-max-270',
                'description' => 'Iconic running shoes with visible Air cushioning',
                'category_id' => $shoesCategory,
                'brand' => 'Nike',
                'model' => 'Air Max 270',
                'sku' => 'NIKE-AM270',
                'specifications' => json_encode([
                    'type' => 'Running shoes',
                    'cushioning' => 'Air Max',
                    'material' => 'Mesh upper',
                ]),
                'is_active' => true,
                'view_count' => 642,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
