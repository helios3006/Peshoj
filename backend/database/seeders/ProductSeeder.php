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
        // Get category IDs
        $smartphoneCategory = DB::table('categories')->where('slug', 'smartphones')->first()->id ?? 2;
        $laptopCategory = DB::table('categories')->where('slug', 'laptops')->first()->id ?? 2;
        $headphonesCategory = DB::table('categories')->where('slug', 'headphones')->first()->id ?? 2;
        $shoesCategory = DB::table('categories')->where('slug', 'shoes')->first()->id ?? 4;

        DB::table('products')->insert([
            // iPhone 15 Pro - 128GB Black Titanium
            [
                'name' => 'iPhone 15 Pro 128GB Black Titanium',
                'slug' => 'iphone-15-pro-128gb-black-titanium',
                'description' => 'Latest flagship smartphone from Apple with A17 Pro chip and titanium design - 128GB storage in Black Titanium',
                'category_id' => $smartphoneCategory,
                'brand' => 'Apple',
                'model' => 'iPhone 15 Pro',
                'sku' => 'IP15PRO-128-BLK',
                'specifications' => json_encode([
                    'screen_size' => '6.1 inch',
                    'processor' => 'A17 Pro',
                    'camera' => '48MP main',
                    'weight' => '187g',
                    'storage' => '128GB',
                    'color' => 'Black Titanium',
                ]),
                'is_active' => true,
                'view_count' => 1523,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // iPhone 15 Pro - 256GB Black Titanium
            [
                'name' => 'iPhone 15 Pro 256GB Black Titanium',
                'slug' => 'iphone-15-pro-256gb-black-titanium',
                'description' => 'Latest flagship smartphone from Apple with A17 Pro chip and titanium design - 256GB storage in Black Titanium',
                'category_id' => $smartphoneCategory,
                'brand' => 'Apple',
                'model' => 'iPhone 15 Pro',
                'sku' => 'IP15PRO-256-BLK',
                'specifications' => json_encode([
                    'screen_size' => '6.1 inch',
                    'processor' => 'A17 Pro',
                    'camera' => '48MP main',
                    'weight' => '187g',
                    'storage' => '256GB',
                    'color' => 'Black Titanium',
                ]),
                'is_active' => true,
                'view_count' => 1342,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // iPhone 15 Pro - 256GB Natural Titanium
            [
                'name' => 'iPhone 15 Pro 256GB Natural Titanium',
                'slug' => 'iphone-15-pro-256gb-natural-titanium',
                'description' => 'Latest flagship smartphone from Apple with A17 Pro chip and titanium design - 256GB storage in Natural Titanium',
                'category_id' => $smartphoneCategory,
                'brand' => 'Apple',
                'model' => 'iPhone 15 Pro',
                'sku' => 'IP15PRO-256-NAT',
                'specifications' => json_encode([
                    'screen_size' => '6.1 inch',
                    'processor' => 'A17 Pro',
                    'camera' => '48MP main',
                    'weight' => '187g',
                    'storage' => '256GB',
                    'color' => 'Natural Titanium',
                ]),
                'is_active' => true,
                'view_count' => 1289,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Samsung Galaxy S24 Ultra - 256GB Titanium Gray
            [
                'name' => 'Samsung Galaxy S24 Ultra 256GB Titanium Gray',
                'slug' => 'samsung-galaxy-s24-ultra-256gb-titanium-gray',
                'description' => 'Premium Android smartphone with S Pen and AI features - 256GB storage in Titanium Gray',
                'category_id' => $smartphoneCategory,
                'brand' => 'Samsung',
                'model' => 'Galaxy S24 Ultra',
                'sku' => 'S24U-256-GRY',
                'specifications' => json_encode([
                    'screen_size' => '6.8 inch',
                    'processor' => 'Snapdragon 8 Gen 3',
                    'camera' => '200MP main',
                    'weight' => '232g',
                    'storage' => '256GB',
                    'color' => 'Titanium Gray',
                ]),
                'is_active' => true,
                'view_count' => 987,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Samsung Galaxy S24 Ultra - 512GB Titanium Gray
            [
                'name' => 'Samsung Galaxy S24 Ultra 512GB Titanium Gray',
                'slug' => 'samsung-galaxy-s24-ultra-512gb-titanium-gray',
                'description' => 'Premium Android smartphone with S Pen and AI features - 512GB storage in Titanium Gray',
                'category_id' => $smartphoneCategory,
                'brand' => 'Samsung',
                'model' => 'Galaxy S24 Ultra',
                'sku' => 'S24U-512-GRY',
                'specifications' => json_encode([
                    'screen_size' => '6.8 inch',
                    'processor' => 'Snapdragon 8 Gen 3',
                    'camera' => '200MP main',
                    'weight' => '232g',
                    'storage' => '512GB',
                    'color' => 'Titanium Gray',
                ]),
                'is_active' => true,
                'view_count' => 876,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // MacBook Pro 14" M3 8GB 512GB
            [
                'name' => 'MacBook Pro 14" M3 8GB 512GB SSD',
                'slug' => 'macbook-pro-14-m3-8gb-512gb',
                'description' => 'Professional laptop with M3 chip and stunning Liquid Retina XDR display',
                'category_id' => $laptopCategory,
                'brand' => 'Apple',
                'model' => 'MacBook Pro 14',
                'sku' => 'MBP14-M3-8GB-512',
                'specifications' => json_encode([
                    'screen_size' => '14.2 inch',
                    'processor' => 'Apple M3',
                    'ram' => '8GB',
                    'storage' => '512GB',
                    'weight' => '1.55kg',
                ]),
                'is_active' => true,
                'view_count' => 2341,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // MacBook Pro 14" M3 16GB 1TB
            [
                'name' => 'MacBook Pro 14" M3 16GB 1TB SSD',
                'slug' => 'macbook-pro-14-m3-16gb-1tb',
                'description' => 'Professional laptop with M3 chip and stunning Liquid Retina XDR display - upgraded configuration',
                'category_id' => $laptopCategory,
                'brand' => 'Apple',
                'model' => 'MacBook Pro 14',
                'sku' => 'MBP14-M3-16GB-1TB',
                'specifications' => json_encode([
                    'screen_size' => '14.2 inch',
                    'processor' => 'Apple M3',
                    'ram' => '16GB',
                    'storage' => '1TB',
                    'weight' => '1.55kg',
                ]),
                'is_active' => true,
                'view_count' => 2156,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Sony WH-1000XM5 Black
            [
                'name' => 'Sony WH-1000XM5 Black',
                'slug' => 'sony-wh-1000xm5-black',
                'description' => 'Premium noise-cancelling wireless headphones in Black',
                'category_id' => $headphonesCategory,
                'brand' => 'Sony',
                'model' => 'WH-1000XM5',
                'sku' => 'SONY-XM5-BLK',
                'specifications' => json_encode([
                    'type' => 'Over-ear',
                    'battery_life' => '30 hours',
                    'noise_cancellation' => 'Yes',
                    'weight' => '250g',
                    'color' => 'Black',
                ]),
                'is_active' => true,
                'view_count' => 756,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Sony WH-1000XM5 Silver
            [
                'name' => 'Sony WH-1000XM5 Silver',
                'slug' => 'sony-wh-1000xm5-silver',
                'description' => 'Premium noise-cancelling wireless headphones in Silver',
                'category_id' => $headphonesCategory,
                'brand' => 'Sony',
                'model' => 'WH-1000XM5',
                'sku' => 'SONY-XM5-SLV',
                'specifications' => json_encode([
                    'type' => 'Over-ear',
                    'battery_life' => '30 hours',
                    'noise_cancellation' => 'Yes',
                    'weight' => '250g',
                    'color' => 'Silver',
                ]),
                'is_active' => true,
                'view_count' => 689,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Nike Air Max 270 Black/White US 9
            [
                'name' => 'Nike Air Max 270 Black/White US 9',
                'slug' => 'nike-air-max-270-black-white-us-9',
                'description' => 'Iconic running shoes with visible Air cushioning - Black/White colorway in US size 9',
                'category_id' => $shoesCategory,
                'brand' => 'Nike',
                'model' => 'Air Max 270',
                'sku' => 'NIKE-AM270-BW-9',
                'specifications' => json_encode([
                    'type' => 'Running shoes',
                    'cushioning' => 'Air Max',
                    'material' => 'Mesh upper',
                    'size' => 'US 9',
                    'color' => 'Black/White',
                ]),
                'is_active' => true,
                'view_count' => 642,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Nike Air Max 270 Triple Black US 10
            [
                'name' => 'Nike Air Max 270 Triple Black US 10',
                'slug' => 'nike-air-max-270-triple-black-us-10',
                'description' => 'Iconic running shoes with visible Air cushioning - Triple Black in US size 10',
                'category_id' => $shoesCategory,
                'brand' => 'Nike',
                'model' => 'Air Max 270',
                'sku' => 'NIKE-AM270-TB-10',
                'specifications' => json_encode([
                    'type' => 'Running shoes',
                    'cushioning' => 'Air Max',
                    'material' => 'Mesh upper',
                    'size' => 'US 10',
                    'color' => 'Triple Black',
                ]),
                'is_active' => true,
                'view_count' => 598,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Nike Air Max 270 White/Blue US 11
            [
                'name' => 'Nike Air Max 270 White/Blue US 11',
                'slug' => 'nike-air-max-270-white-blue-us-11',
                'description' => 'Iconic running shoes with visible Air cushioning - White/Blue colorway in US size 11',
                'category_id' => $shoesCategory,
                'brand' => 'Nike',
                'model' => 'Air Max 270',
                'sku' => 'NIKE-AM270-WB-11',
                'specifications' => json_encode([
                    'type' => 'Running shoes',
                    'cushioning' => 'Air Max',
                    'material' => 'Mesh upper',
                    'size' => 'US 11',
                    'color' => 'White/Blue',
                ]),
                'is_active' => true,
                'view_count' => 523,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
