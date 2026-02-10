<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PriceHistorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $histories = [];
        
        // Get price IDs from product_prices table
        // Each price record has: product_variant_id, store_id
        // We need to find the product_price_id for each combination
        
        // Helper function to get product_price_id
        $getPriceId = function($variantId, $storeId) {
            return DB::table('product_prices')
                ->where('product_variant_id', $variantId)
                ->where('store_id', $storeId)
                ->value('id');
        };
        
        // iPhone 15 Pro 128GB at Amazon (variant 1, store 1)
        // Started at $1049, dropped to current $999
        $priceId = $getPriceId(1, 1);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 1049.00, 'recorded_at' => Carbon::now()->subDays(30)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1039.00, 'recorded_at' => Carbon::now()->subDays(20)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1029.00, 'recorded_at' => Carbon::now()->subDays(15)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1019.00, 'recorded_at' => Carbon::now()->subDays(10)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1009.00, 'recorded_at' => Carbon::now()->subDays(5)];
        }
        
        // iPhone 15 Pro 128GB at Best Buy (variant 1, store 2)
        $priceId = $getPriceId(1, 2);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 1049.00, 'recorded_at' => Carbon::now()->subDays(30)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1029.00, 'recorded_at' => Carbon::now()->subDays(18)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1019.00, 'recorded_at' => Carbon::now()->subDays(12)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1009.00, 'recorded_at' => Carbon::now()->subDays(7)];
        }
        
        // Samsung S24 Ultra 256GB at Amazon (variant 4, store 1)
        // Started at $1299, showing bigger discount history
        $priceId = $getPriceId(4, 1);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 1299.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(25)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1279.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(20)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1249.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(15)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1229.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(8)];
        }
        
        // Samsung S24 Ultra 256GB at Best Buy (variant 4, store 2)
        $priceId = $getPriceId(4, 2);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 1299.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(25)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1279.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(17)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1259.99, 'original_price' => 1299.99, 'recorded_at' => Carbon::now()->subDays(10)];
        }
        
        // MacBook Pro at Amazon (variant 6, store 1)
        // Stable pricing (Apple products rarely drop)
        $priceId = $getPriceId(6, 1);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 1999.00, 'recorded_at' => Carbon::now()->subDays(30)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1999.00, 'recorded_at' => Carbon::now()->subDays(15)];
        }
        
        // MacBook Pro at Newegg (variant 6, store 6)
        // One price drop
        $priceId = $getPriceId(6, 6);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 1999.00, 'recorded_at' => Carbon::now()->subDays(20)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 1979.99, 'recorded_at' => Carbon::now()->subDays(10)];
        }
        
        // Sony WH-1000XM5 Black at Amazon (variant 8, store 1)
        // Showing good discount over time
        $priceId = $getPriceId(8, 1);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 399.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(28)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 389.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(22)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 379.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(16)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 369.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(10)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 359.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(5)];
        }
        
        // Sony WH-1000XM5 Black at Best Buy (variant 8, store 2)
        $priceId = $getPriceId(8, 2);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 399.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(28)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 389.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(14)];
        }
        
        // Sony WH-1000XM5 Black at Walmart (variant 8, store 3)
        $priceId = $getPriceId(8, 3);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 399.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(25)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 389.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(18)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 379.99, 'original_price' => 399.99, 'recorded_at' => Carbon::now()->subDays(9)];
        }
        
        // Nike Air Max 270 at Amazon (variant 10, store 1)
        $priceId = $getPriceId(10, 1);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 160.00, 'original_price' => 160.00, 'recorded_at' => Carbon::now()->subDays(20)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 155.00, 'original_price' => 160.00, 'recorded_at' => Carbon::now()->subDays(12)];
        }
        
        // Nike Air Max 270 at Target (variant 10, store 4)
        $priceId = $getPriceId(10, 4);
        if ($priceId) {
            $histories[] = ['product_price_id' => $priceId, 'price' => 160.00, 'original_price' => 160.00, 'recorded_at' => Carbon::now()->subDays(18)];
            $histories[] = ['product_price_id' => $priceId, 'price' => 157.99, 'original_price' => 160.00, 'recorded_at' => Carbon::now()->subDays(10)];
        }
        
        // Insert all history records
        foreach ($histories as $history) {
            DB::table('price_histories')->insert($history);
        }
    }
}
