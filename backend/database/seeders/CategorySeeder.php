<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Parent categories
        $home = DB::table('categories')->insertGetId([
            'name' => 'Home',
            'slug' => 'home',
            'description' => 'Home products and furniture',
            'icon' => 'Home',
            'order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $electronics = DB::table('categories')->insertGetId([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'description' => 'Electronic devices and gadgets',
            'icon' => 'Monitor',
            'order' => 2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $electrodomestics = DB::table('categories')->insertGetId([
            'name' => 'Electrodomestics',
            'slug' => 'electrodomestics',
            'description' => 'Home appliances and kitchen electronics',
            'icon' => 'Refrigerator',
            'order' => 3,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $clothing = DB::table('categories')->insertGetId([
            'name' => 'Clothing',
            'slug' => 'clothes',
            'description' => 'Fashion and apparel',
            'icon' => 'Shirt',
            'order' => 4,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $health = DB::table('categories')->insertGetId([
            'name' => 'Health',
            'slug' => 'wellbeing',
            'description' => 'Health and wellness products',
            'icon' => 'Heart',
            'order' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $skincare = DB::table('categories')->insertGetId([
            'name' => 'Skincare',
            'slug' => 'skincare',
            'description' => 'Beauty and skincare products',
            'icon' => 'Sparkles',
            'order' => 6,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Subcategories for Electronics
        DB::table('categories')->insert([
            [
                'name' => 'Smartphones',
                'slug' => 'smartphones',
                'description' => 'Mobile phones and accessories',
                'parent_id' => $electronics,
                'order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Laptops',
                'slug' => 'laptops',
                'description' => 'Laptops and notebooks',
                'parent_id' => $electronics,
                'order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Headphones',
                'slug' => 'headphones',
                'description' => 'Headphones and earbuds',
                'parent_id' => $electronics,
                'order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Subcategories for Clothing
        DB::table('categories')->insert([
            [
                'name' => 'Men\'s Clothing',
                'slug' => 'mens-clothing',
                'description' => 'Clothing for men',
                'parent_id' => $clothing,
                'order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Women\'s Clothing',
                'slug' => 'womens-clothing',
                'description' => 'Clothing for women',
                'parent_id' => $clothing,
                'order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Shoes',
                'slug' => 'shoes',
                'description' => 'Footwear for everyone',
                'parent_id' => $clothing,
                'order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
