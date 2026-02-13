<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('stores')->insert([
            [
                'name' => 'Amazon',
                'slug' => 'amazon',
                'description' => 'Online marketplace with a wide selection of products',
                'website_url' => 'https://www.amazon.com',
                'logo_url' => null,
                'country' => 'US',
                'commission_rate' => 4.00,
                'is_active' => true,
                'scraping_priority' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Best Buy',
                'slug' => 'best-buy',
                'description' => 'Consumer electronics retailer',
                'website_url' => 'https://www.bestbuy.com',
                'logo_url' => null,
                'country' => 'US',
                'commission_rate' => 3.50,
                'is_active' => true,
                'scraping_priority' => 9,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Walmart',
                'slug' => 'walmart',
                'description' => 'Discount department store',
                'website_url' => 'https://www.walmart.com',
                'logo_url' => null,
                'country' => 'US',
                'commission_rate' => 3.00,
                'is_active' => true,
                'scraping_priority' => 8,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Target',
                'slug' => 'target',
                'description' => 'Retail chain for home goods and apparel',
                'website_url' => 'https://www.target.com',
                'logo_url' => null,
                'country' => 'US',
                'commission_rate' => 3.00,
                'is_active' => true,
                'scraping_priority' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'eBay',
                'slug' => 'ebay',
                'description' => 'Online auction and shopping website',
                'website_url' => 'https://www.ebay.com',
                'logo_url' => null,
                'country' => 'US',
                'commission_rate' => 5.00,
                'is_active' => true,
                'scraping_priority' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Newegg',
                'slug' => 'newegg',
                'description' => 'Online retailer of computer hardware and electronics',
                'website_url' => 'https://www.newegg.com',
                'logo_url' => null,
                'country' => 'US',
                'commission_rate' => 2.50,
                'is_active' => true,
                'scraping_priority' => 8,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
