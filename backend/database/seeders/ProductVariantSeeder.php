<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductVariantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // iPhone 15 Pro variants (product_id: 1)
        DB::table('product_variants')->insert([
            [
                'product_id' => 1,
                'sku' => 'IP15PRO-128-BLK',
                'name' => '128GB Black Titanium',
                'attributes' => json_encode(['storage' => '128GB', 'color' => 'Black Titanium']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 1,
                'sku' => 'IP15PRO-256-BLK',
                'name' => '256GB Black Titanium',
                'attributes' => json_encode(['storage' => '256GB', 'color' => 'Black Titanium']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 1,
                'sku' => 'IP15PRO-256-NAT',
                'name' => '256GB Natural Titanium',
                'attributes' => json_encode(['storage' => '256GB', 'color' => 'Natural Titanium']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Samsung Galaxy S24 Ultra variants (product_id: 2)
        DB::table('product_variants')->insert([
            [
                'product_id' => 2,
                'sku' => 'S24U-256-GRY',
                'name' => '256GB Titanium Gray',
                'attributes' => json_encode(['storage' => '256GB', 'color' => 'Titanium Gray']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 2,
                'sku' => 'S24U-512-GRY',
                'name' => '512GB Titanium Gray',
                'attributes' => json_encode(['storage' => '512GB', 'color' => 'Titanium Gray']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // MacBook Pro 14" variants (product_id: 3)
        DB::table('product_variants')->insert([
            [
                'product_id' => 3,
                'sku' => 'MBP14-M3-8GB-512',
                'name' => 'M3, 8GB RAM, 512GB SSD',
                'attributes' => json_encode(['processor' => 'M3', 'ram' => '8GB', 'storage' => '512GB']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 3,
                'sku' => 'MBP14-M3-16GB-1TB',
                'name' => 'M3, 16GB RAM, 1TB SSD',
                'attributes' => json_encode(['processor' => 'M3', 'ram' => '16GB', 'storage' => '1TB']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Sony WH-1000XM5 variants (product_id: 4)
        DB::table('product_variants')->insert([
            [
                'product_id' => 4,
                'sku' => 'SONY-XM5-BLK',
                'name' => 'Black',
                'attributes' => json_encode(['color' => 'Black']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 4,
                'sku' => 'SONY-XM5-SLV',
                'name' => 'Silver',
                'attributes' => json_encode(['color' => 'Silver']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Nike Air Max 270 variants (product_id: 5)
        DB::table('product_variants')->insert([
            [
                'product_id' => 5,
                'sku' => 'NIKE-AM270-10-BLK',
                'name' => 'Size 10 - Black/White',
                'attributes' => json_encode(['size' => '10', 'color' => 'Black/White']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 5,
                'sku' => 'NIKE-AM270-11-BLK',
                'name' => 'Size 11 - Black/White',
                'attributes' => json_encode(['size' => '11', 'color' => 'Black/White']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => 5,
                'sku' => 'NIKE-AM270-10-WHT',
                'name' => 'Size 10 - Triple White',
                'attributes' => json_encode(['size' => '10', 'color' => 'Triple White']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
