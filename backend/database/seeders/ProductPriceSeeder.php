<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductPriceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $usdCurrency = 1; // USD currency_id
        $stores = DB::table('stores')->pluck('id')->toArray();

        $prices = [];

        // iPhone 15 Pro 128GB Black Titanium (product_id: 1)
        $prices[] = ['product_id' => 1, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 999.00, 'original_price' => 999.00, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/iphone-15-pro-128gb-black'];
        $prices[] = ['product_id' => 1, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 999.00, 'original_price' => 999.00, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/iphone-15-pro-128gb-black'];
        $prices[] = ['product_id' => 1, 'store_id' => 4, 'currency_id' => $usdCurrency, 'price' => 1019.99, 'original_price' => 1049.99, 'stock_status' => 'in_stock', 'product_url' => 'https://target.com/iphone-15-pro-128gb-black'];

        // iPhone 15 Pro 256GB Black Titanium (product_id: 2)
        $prices[] = ['product_id' => 2, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 1099.00, 'original_price' => 1099.00, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/iphone-15-pro-256gb-black'];
        $prices[] = ['product_id' => 2, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 1099.00, 'original_price' => 1099.00, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/iphone-15-pro-256gb-black'];
        $prices[] = ['product_id' => 2, 'store_id' => 3, 'currency_id' => $usdCurrency, 'price' => 1089.99, 'original_price' => 1099.00, 'stock_status' => 'in_stock', 'product_url' => 'https://walmart.com/iphone-15-pro-256gb-black'];

        // iPhone 15 Pro 256GB Natural Titanium (product_id: 3)
        $prices[] = ['product_id' => 3, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 1099.00, 'original_price' => 1099.00, 'stock_status' => 'limited_stock', 'product_url' => 'https://amazon.com/iphone-15-pro-256gb-natural'];
        $prices[] = ['product_id' => 3, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 1099.00, 'original_price' => 1099.00, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/iphone-15-pro-256gb-natural'];

        // Samsung S24 Ultra 256GB Titanium Gray (product_id: 4)
        $prices[] = ['product_id' => 4, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 1199.99, 'original_price' => 1299.99, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/samsung-s24-ultra-256gb'];
        $prices[] = ['product_id' => 4, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 1249.99, 'original_price' => 1299.99, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/samsung-s24-ultra-256gb'];
        $prices[] = ['product_id' => 4, 'store_id' => 3, 'currency_id' => $usdCurrency, 'price' => 1229.99, 'original_price' => 1299.99, 'stock_status' => 'in_stock', 'product_url' => 'https://walmart.com/samsung-s24-ultra-256gb'];

        // Samsung S24 Ultra 512GB Titanium Gray (product_id: 5)
        $prices[] = ['product_id' => 5, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 1399.99, 'original_price' => 1419.99, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/samsung-s24-ultra-512gb'];
        $prices[] = ['product_id' => 5, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 1419.99, 'original_price' => 1419.99, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/samsung-s24-ultra-512gb'];

        // MacBook Pro 14" M3 8GB 512GB (product_id: 6)
        $prices[] = ['product_id' => 6, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 1999.00, 'original_price' => 1999.00, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/macbook-pro-14-8gb-512gb'];
        $prices[] = ['product_id' => 6, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 1999.00, 'original_price' => 1999.00, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/macbook-pro-14-8gb-512gb'];
        $prices[] = ['product_id' => 6, 'store_id' => 6, 'currency_id' => $usdCurrency, 'price' => 1949.99, 'original_price' => 1999.00, 'stock_status' => 'in_stock', 'product_url' => 'https://newegg.com/macbook-pro-14-8gb-512gb'];

        // MacBook Pro 14" M3 16GB 1TB (product_id: 7)
        $prices[] = ['product_id' => 7, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 2499.00, 'original_price' => 2499.00, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/macbook-pro-14-16gb-1tb'];
        $prices[] = ['product_id' => 7, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 2499.00, 'original_price' => 2499.00, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/macbook-pro-14-16gb-1tb'];

        // Sony WH-1000XM5 Black (product_id: 8)
        $prices[] = ['product_id' => 8, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 349.99, 'original_price' => 399.99, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/sony-wh1000xm5-black'];
        $prices[] = ['product_id' => 8, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 379.99, 'original_price' => 399.99, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/sony-wh1000xm5-black'];
        $prices[] = ['product_id' => 8, 'store_id' => 3, 'currency_id' => $usdCurrency, 'price' => 369.99, 'original_price' => 399.99, 'stock_status' => 'in_stock', 'product_url' => 'https://walmart.com/sony-wh1000xm5-black'];
        $prices[] = ['product_id' => 8, 'store_id' => 4, 'currency_id' => $usdCurrency, 'price' => 389.99, 'original_price' => 399.99, 'stock_status' => 'in_stock', 'product_url' => 'https://target.com/sony-wh1000xm5-black'];

        // Sony WH-1000XM5 Silver (product_id: 9)
        $prices[] = ['product_id' => 9, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 359.99, 'original_price' => 399.99, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/sony-wh1000xm5-silver'];
        $prices[] = ['product_id' => 9, 'store_id' => 2, 'currency_id' => $usdCurrency, 'price' => 379.99, 'original_price' => 399.99, 'stock_status' => 'in_stock', 'product_url' => 'https://bestbuy.com/sony-wh1000xm5-silver'];
        $prices[] = ['product_id' => 9, 'store_id' => 3, 'currency_id' => $usdCurrency, 'price' => 369.99, 'original_price' => 399.99, 'stock_status' => 'limited_stock', 'product_url' => 'https://walmart.com/sony-wh1000xm5-silver'];

        // Nike Air Max 270 Black/White US 9 (product_id: 10)
        $prices[] = ['product_id' => 10, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 149.99, 'original_price' => 160.00, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/nike-air-max-270-black-white-us9'];
        $prices[] = ['product_id' => 10, 'store_id' => 3, 'currency_id' => $usdCurrency, 'price' => 159.99, 'original_price' => 160.00, 'stock_status' => 'in_stock', 'product_url' => 'https://walmart.com/nike-air-max-270-black-white-us9'];
        $prices[] = ['product_id' => 10, 'store_id' => 4, 'currency_id' => $usdCurrency, 'price' => 154.99, 'original_price' => 160.00, 'stock_status' => 'in_stock', 'product_url' => 'https://target.com/nike-air-max-270-black-white-us9'];

        // Nike Air Max 270 Triple Black US 10 (product_id: 11)
        $prices[] = ['product_id' => 11, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 149.99, 'original_price' => 160.00, 'stock_status' => 'in_stock', 'product_url' => 'https://amazon.com/nike-air-max-270-triple-black-us10'];
        $prices[] = ['product_id' => 11, 'store_id' => 3, 'currency_id' => $usdCurrency, 'price' => 159.99, 'original_price' => 160.00, 'stock_status' => 'in_stock', 'product_url' => 'https://walmart.com/nike-air-max-270-triple-black-us10'];

        // Nike Air Max 270 White/Blue US 11 (product_id: 12)
        $prices[] = ['product_id' => 12, 'store_id' => 1, 'currency_id' => $usdCurrency, 'price' => 149.99, 'original_price' => 160.00, 'stock_status' => 'limited_stock', 'product_url' => 'https://amazon.com/nike-air-max-270-white-blue-us11'];
        $prices[] = ['product_id' => 12, 'store_id' => 4, 'currency_id' => $usdCurrency, 'price' => 154.99, 'original_price' => 160.00, 'stock_status' => 'in_stock', 'product_url' => 'https://target.com/nike-air-max-270-white-blue-us11'];

        // Insert all prices
        foreach ($prices as $price) {
            DB::table('product_prices')->insert(array_merge($price, [
                'condition' => 'new',
                'is_available' => true,
                'last_checked_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
}
