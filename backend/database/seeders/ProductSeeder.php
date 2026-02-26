<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

        $this->command->info('Generating 20,000 products...');

        // Get stores and currency for price generation
        $stores = DB::table('stores')->pluck('id')->toArray();
        $currencyId = DB::table('currencies')->where('code', 'USD')->first()->id ?? 1;

        if (empty($stores)) {
            $this->command->warn('No stores found. Skipping price generation.');
        }

        // Generate 10,000 smartphones
        $this->generateSmartphones($smartphoneCategory, 10000, $stores, $currencyId);

        // Generate 10,000 laptops
        $this->generateLaptops($laptopCategory, 10000, $stores, $currencyId);

        $this->command->info('Products seeded successfully!');

        $this->command->info('Products seeded successfully!');
    }

    private function generateSmartphones(int $categoryId, int $count, array $stores, int $currencyId): void
    {
        $this->command->info("Generating {$count} smartphones...");

        $brands = [
            'Apple' => [
                'models' => ['iPhone 15 Pro Max', 'iPhone 15 Pro', 'iPhone 15 Plus', 'iPhone 15', 'iPhone 14 Pro Max', 'iPhone 14 Pro', 'iPhone 14', 'iPhone 13 Pro', 'iPhone 13', 'iPhone 12'],
                'processors' => ['A17 Pro', 'A16 Bionic', 'A15 Bionic', 'A14 Bionic'],
                'screen_sizes' => ['6.1 inch', '6.7 inch', '5.8 inch'],
                'price_range' => [799, 1599],
            ],
            'Samsung' => [
                'models' => ['Galaxy S24 Ultra', 'Galaxy S24+', 'Galaxy S24', 'Galaxy S23 Ultra', 'Galaxy S23', 'Galaxy S22 Ultra', 'Galaxy Z Fold 5', 'Galaxy Z Flip 5', 'Galaxy A54', 'Galaxy A34'],
                'processors' => ['Snapdragon 8 Gen 3', 'Snapdragon 8 Gen 2', 'Snapdragon 8 Gen 1', 'Exynos 2400'],
                'screen_sizes' => ['6.1 inch', '6.6 inch', '6.8 inch', '7.6 inch'],
                'price_range' => [299, 1499],
            ],
            'Google' => [
                'models' => ['Pixel 8 Pro', 'Pixel 8', 'Pixel 7 Pro', 'Pixel 7', 'Pixel 7a', 'Pixel 6 Pro', 'Pixel 6'],
                'processors' => ['Google Tensor G3', 'Google Tensor G2', 'Google Tensor'],
                'screen_sizes' => ['6.2 inch', '6.7 inch', '6.3 inch'],
                'price_range' => [449, 1099],
            ],
            'OnePlus' => [
                'models' => ['OnePlus 12', 'OnePlus 11', 'OnePlus 10 Pro', 'OnePlus Nord 3', 'OnePlus Nord CE 3'],
                'processors' => ['Snapdragon 8 Gen 3', 'Snapdragon 8 Gen 2', 'Snapdragon 8 Gen 1'],
                'screen_sizes' => ['6.55 inch', '6.7 inch', '6.82 inch'],
                'price_range' => [299, 899],
            ],
            'Xiaomi' => [
                'models' => ['Xiaomi 14 Pro', 'Xiaomi 14', 'Xiaomi 13 Pro', 'Xiaomi 13', 'Redmi Note 13 Pro', 'Redmi Note 12 Pro', 'Poco F5 Pro', 'Poco X5 Pro'],
                'processors' => ['Snapdragon 8 Gen 3', 'Snapdragon 8 Gen 2', 'Dimensity 8200', 'Snapdragon 778G'],
                'screen_sizes' => ['6.36 inch', '6.67 inch', '6.73 inch'],
                'price_range' => [199, 999],
            ],
        ];

        $storageOptions = ['64GB', '128GB', '256GB', '512GB', '1TB'];
        $ramOptions = ['4GB', '6GB', '8GB', '12GB', '16GB'];
        $colors = ['Black', 'White', 'Blue', 'Gray', 'Silver', 'Gold', 'Red', 'Green', 'Purple', 'Titanium', 'Midnight', 'Starlight'];

        $products = [];
        $batch = 0;

        for ($i = 0; $i < $count; $i++) {
            $brand = array_rand($brands);
            $brandData = $brands[$brand];
            $model = $brandData['models'][array_rand($brandData['models'])];
            $storage = $storageOptions[array_rand($storageOptions)];
            $ram = $ramOptions[array_rand($ramOptions)];
            $color = $colors[array_rand($colors)];
            $processor = $brandData['processors'][array_rand($brandData['processors'])];
            $screenSize = $brandData['screen_sizes'][array_rand($brandData['screen_sizes'])];

            $name = "{$brand} {$model} {$storage} {$color}";
            $slug = Str::slug($name) . '-' . Str::random(6);
            $sku = strtoupper(substr($brand, 0, 3) . '-' . str_replace(' ', '', $model) . '-' . $storage . '-' . substr($color, 0, 3) . '-' . Str::random(4));

            $basePrice = rand($brandData['price_range'][0], $brandData['price_range'][1]);

            $products[] = [
                'name' => $name,
                'slug' => $slug,
                'description' => "Premium {$brand} smartphone featuring {$processor} processor, {$screenSize} display, {$storage} storage and {$ram} RAM in {$color}",
                'category_id' => $categoryId,
                'brand' => $brand,
                'model' => $model,
                'sku' => $sku,
                'specifications' => json_encode([
                    'screen_size' => $screenSize,
                    'processor' => $processor,
                    'camera' => rand(12, 200) . 'MP main',
                    'weight' => rand(150, 240) . 'g',
                    'storage' => $storage,
                    'ram' => $ram,
                    'color' => $color,
                ]),
                'is_active' => true,
                'view_count' => rand(0, 5000),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Insert in batches of 500
            if (count($products) >= 500) {
                $this->insertProductsWithPrices($products, $stores, $currencyId);
                $batch++;
                $this->command->info("  Inserted batch {$batch} (smartphones)");
                $products = [];
            }
        }

        // Insert remaining products
        if (!empty($products)) {
            $this->insertProductsWithPrices($products, $stores, $currencyId);
            $this->command->info("  Inserted final batch (smartphones)");
        }
    }

    private function generateLaptops(int $categoryId, int $count, array $stores, int $currencyId): void
    {
        $this->command->info("Generating {$count} laptops...");

        $brands = [
            'Apple' => [
                'models' => ['MacBook Pro 16"', 'MacBook Pro 14"', 'MacBook Air 15"', 'MacBook Air 13"'],
                'processors' => ['Apple M3 Max', 'Apple M3 Pro', 'Apple M3', 'Apple M2', 'Apple M1'],
                'screen_sizes' => ['13.6 inch', '14.2 inch', '15.3 inch', '16.2 inch'],
                'price_range' => [999, 3499],
            ],
            'Dell' => [
                'models' => ['XPS 17', 'XPS 15', 'XPS 13', 'Inspiron 16', 'Inspiron 15', 'Inspiron 14'],
                'processors' => ['Intel Core i9-13900H', 'Intel Core i7-13700H', 'Intel Core i5-1340P', 'AMD Ryzen 7 7840HS', 'AMD Ryzen 5 7640HS'],
                'screen_sizes' => ['13.4 inch', '14 inch', '15.6 inch', '16 inch', '17 inch'],
                'price_range' => [499, 2999],
            ],
            'HP' => [
                'models' => ['Envy 17', 'Envy 16', 'Envy 15', 'Pavilion 15', 'Pavilion 14', 'Spectre x360 16', 'Spectre x360 14'],
                'processors' => ['Intel Core i9-13900H', 'Intel Core i7-1355U', 'Intel Core i5-1335U', 'AMD Ryzen 7 7735HS'],
                'screen_sizes' => ['14 inch', '15.6 inch', '16.1 inch', '17.3 inch'],
                'price_range' => [449, 2499],
            ],
            'Lenovo' => [
                'models' => ['ThinkPad X1 Carbon', 'ThinkPad X1 Extreme', 'ThinkPad P1', 'IdeaPad 5 Pro', 'IdeaPad Slim 5', 'Legion 5 Pro'],
                'processors' => ['Intel Core i9-13900H', 'Intel Core i7-1365U', 'Intel Core i5-1335U', 'AMD Ryzen 9 7940HS', 'AMD Ryzen 7 7735HS'],
                'screen_sizes' => ['14 inch', '15.6 inch', '16 inch', '17.3 inch'],
                'price_range' => [549, 3199],
            ],
            'ASUS' => [
                'models' => ['ROG Zephyrus G16', 'ROG Zephyrus G14', 'ZenBook Pro 16X', 'ZenBook 14', 'VivoBook Pro 15', 'TUF Gaming F15'],
                'processors' => ['Intel Core i9-13900H', 'Intel Core i7-13700H', 'AMD Ryzen 9 7940HS', 'AMD Ryzen 7 7735HS', 'AMD Ryzen 5 7535HS'],
                'screen_sizes' => ['14 inch', '15.6 inch', '16 inch', '17.3 inch'],
                'price_range' => [599, 2899],
            ],
        ];

        $ramOptions = ['8GB', '16GB', '32GB', '64GB'];
        $storageOptions = ['256GB', '512GB', '1TB', '2TB'];
        $colors = ['Silver', 'Space Gray', 'Midnight', 'Black', 'White', 'Blue', 'Gold'];

        $products = [];
        $batch = 0;

        for ($i = 0; $i < $count; $i++) {
            $brand = array_rand($brands);
            $brandData = $brands[$brand];
            $model = $brandData['models'][array_rand($brandData['models'])];
            $ram = $ramOptions[array_rand($ramOptions)];
            $storage = $storageOptions[array_rand($storageOptions)];
            $color = $colors[array_rand($colors)];
            $processor = $brandData['processors'][array_rand($brandData['processors'])];
            $screenSize = $brandData['screen_sizes'][array_rand($brandData['screen_sizes'])];

            $name = "{$brand} {$model} {$ram} {$storage} {$color}";
            $slug = Str::slug($name) . '-' . Str::random(6);
            $sku = strtoupper(substr($brand, 0, 3) . '-' . str_replace(' ', '', $model) . '-' . $ram . '-' . $storage . '-' . Str::random(4));

            $basePrice = rand($brandData['price_range'][0], $brandData['price_range'][1]);

            $products[] = [
                'name' => $name,
                'slug' => $slug,
                'description' => "Professional {$brand} laptop powered by {$processor}, featuring {$screenSize} display, {$ram} RAM and {$storage} SSD in {$color}",
                'category_id' => $categoryId,
                'brand' => $brand,
                'model' => $model,
                'sku' => $sku,
                'specifications' => json_encode([
                    'screen_size' => $screenSize,
                    'processor' => $processor,
                    'ram' => $ram,
                    'storage' => $storage,
                    'weight' => number_format(rand(12, 25) / 10, 2) . 'kg',
                    'color' => $color,
                ]),
                'is_active' => true,
                'view_count' => rand(0, 5000),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Insert in batches of 500
            if (count($products) >= 500) {
                $this->insertProductsWithPrices($products, $stores, $currencyId);
                $batch++;
                $this->command->info("  Inserted batch {$batch} (laptops)");
                $products = [];
            }
        }

        // Insert remaining products
        if (!empty($products)) {
            $this->insertProductsWithPrices($products, $stores, $currencyId);
            $this->command->info("  Inserted final batch (laptops)");
        }
    }

    private function insertProductsWithPrices(array $products, array $stores, int $currencyId): void
    {
        // First, insert products and get their IDs
        DB::table('products')->insert($products);

        // Get the IDs of the just-inserted products by their SKUs
        $skus = array_column($products, 'sku');
        $insertedProducts = DB::table('products')
            ->whereIn('sku', $skus)
            ->select('id', 'sku')
            ->get()
            ->keyBy('sku');

        // Now generate prices for each product
        $prices = [];
        foreach ($products as $product) {
            $productId = $insertedProducts[$product['sku']]->id ?? null;
            if (!$productId) {
                continue;
            }

            // Determine base price from specifications
            $storage = json_decode($product['specifications'], true)['storage'] ?? '256GB';
            $basePrice = $this->calculateBasePrice($product['brand'], $storage);

            // Generate prices for 2-4 random stores
            $numStores = rand(2, min(4, count($stores)));
            $selectedStores = (array) array_rand(array_flip($stores), $numStores);

            foreach ($selectedStores as $storeId) {
                // Add price variation per store (-10% to +15%)
                $priceVariation = $basePrice * (rand(-10, 15) / 100);
                $finalPrice = round($basePrice + $priceVariation, 2);

                // 30% chance of having a sale (original_price)
                $originalPrice = null;
                if (rand(1, 100) <= 30) {
                    $originalPrice = round($finalPrice * rand(110, 130) / 100, 2);
                }

                $prices[] = [
                    'product_id' => $productId,
                    'store_id' => $storeId,
                    'currency_id' => $currencyId,
                    'price' => $finalPrice,
                    'original_price' => $originalPrice,
                    'product_url' => "https://store{$storeId}.com/product/{$product['slug']}",
                    'stock_status' => ['in_stock', 'limited_stock', 'out_of_stock'][array_rand(['in_stock', 'limited_stock', 'out_of_stock'])],
                    'condition' => 'new',
                    'is_available' => rand(1, 100) <= 95, // 95% available
                    'last_checked_at' => now()->subMinutes(rand(1, 1440)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert all prices in one go
        if (!empty($prices)) {
            // Split into chunks to avoid hitting max query size
            foreach (array_chunk($prices, 1000) as $chunk) {
                DB::table('product_prices')->insert($chunk);
            }
        }
    }

    private function calculateBasePrice(string $brand, string $storage): float
    {
        // Base prices by brand
        $brandMultipliers = [
            'Apple' => 1.3,
            'Samsung' => 1.0,
            'Google' => 0.9,
            'OnePlus' => 0.7,
            'Xiaomi' => 0.6,
            'Dell' => 0.9,
            'HP' => 0.8,
            'Lenovo' => 0.85,
            'ASUS' => 0.85,
        ];

        // Storage impact
        $storageValues = [
            '64GB' => 300,
            '128GB' => 400,
            '256GB' => 600,
            '512GB' => 800,
            '1TB' => 1200,
            '2TB' => 1800,
            '8GB' => 700,   // RAM for laptops
            '16GB' => 900,
            '32GB' => 1400,
            '64GB' => 2000,
        ];

        $multiplier = $brandMultipliers[$brand] ?? 1.0;
        $baseValue = $storageValues[$storage] ?? 500;

        return round($baseValue * $multiplier, 2);
    }
}
