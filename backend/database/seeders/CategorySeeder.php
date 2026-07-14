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

        // Electronics subcategories (Level 2)
        $computers = DB::table('categories')->insertGetId([
            'name' => 'Computers',
            'slug' => 'computers',
            'description' => 'Desktop computers and accessories',
            'image' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=500',
            'parent_id' => $electronics,
            'order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $peripherals = DB::table('categories')->insertGetId([
            'name' => 'Peripherals',
            'slug' => 'peripherals',
            'description' => 'Computer peripherals and accessories',
            'image' => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=500',
            'parent_id' => $electronics,
            'order' => 2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $components = DB::table('categories')->insertGetId([
            'name' => 'Components',
            'slug' => 'components',
            'description' => 'Computer components',
            'image' => 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=500',
            'parent_id' => $electronics,
            'order' => 3,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $storage = DB::table('categories')->insertGetId([
            'name' => 'Storage',
            'slug' => 'storage',
            'description' => 'Storage devices and solutions',
            'image' => 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=500',
            'parent_id' => $electronics,
            'order' => 4,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $networking = DB::table('categories')->insertGetId([
            'name' => 'Networking',
            'slug' => 'networking',
            'description' => 'Network devices and accessories',
            'image' => 'https://images.unsplash.com/photo-1606904825846-647eb07f5be2?w=500',
            'parent_id' => $electronics,
            'order' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $software = DB::table('categories')->insertGetId([
            'name' => 'Software',
            'slug' => 'software',
            'description' => 'Computer software and licenses',
            'image' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=500',
            'parent_id' => $electronics,
            'order' => 6,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $phones = DB::table('categories')->insertGetId([
            'name' => 'Phones',
            'slug' => 'phones',
            'description' => 'Smartphones and mobile devices',
            'image' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=500',
            'parent_id' => $electronics,
            'order' => 7,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Level 3 - Phones subcategories
        DB::table('categories')->insert([
            [
                'name' => 'Smartphones',
                'slug' => 'smartphones',
                'parent_id' => $phones,
                'order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Feature Phones',
                'slug' => 'feature-phones',
                'parent_id' => $phones,
                'order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Level 3 - Computers subcategories
        DB::table('categories')->insert([
            [
                'name' => 'Desktop Computers',
                'slug' => 'desktop-computers',
                'parent_id' => $computers,
                'order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Laptops',
                'slug' => 'laptops',
                'parent_id' => $computers,
                'order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Single-Board Computers',
                'slug' => 'single-board-computers',
                'parent_id' => $computers,
                'order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Tablets',
                'slug' => 'tablets',
                'parent_id' => $computers,
                'order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'eReaders',
                'slug' => 'ereaders',
                'parent_id' => $computers,
                'order' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Level 3 - Peripherals subcategories
        DB::table('categories')->insert([
            [
                'name' => '3D Printing',
                'slug' => '3d-printing',
                'parent_id' => $peripherals,
                'order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Computer Accessories',
                'slug' => 'computer-accessories',
                'parent_id' => $peripherals,
                'order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Computer Mice',
                'slug' => 'computer-mice',
                'parent_id' => $peripherals,
                'order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Graphics Tablets',
                'slug' => 'graphics-tablets',
                'parent_id' => $peripherals,
                'order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Ink & Toners',
                'slug' => 'ink-and-toners',
                'parent_id' => $peripherals,
                'order' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Level 3 - Components subcategories
        DB::table('categories')->insert([
            [
                'name' => 'CPUs',
                'slug' => 'cpus',
                'parent_id' => $components,
                'order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Capture & TV Cards',
                'slug' => 'capture-tv-cards',
                'parent_id' => $components,
                'order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Computer Cases',
                'slug' => 'computer-cases',
                'parent_id' => $components,
                'order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Computer Cooling',
                'slug' => 'computer-cooling',
                'parent_id' => $components,
                'order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Controller Cards',
                'slug' => 'controller-cards',
                'parent_id' => $components,
                'order' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Clothing subcategories (Level 2)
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
