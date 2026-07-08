<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Rename "Custom Build PC" → "Kompjutera" (merges monitors + components + desktops)
        DB::table('categories')->where('id', 55)->update([
            'name' => 'Kompjutera',
            'slug' => 'kompjutera',
        ]);

        // Move Monitor (54) and Komponente (61) products into Kompjutera (55)
        DB::table('products')->where('category_id', 54)->update(['category_id' => 55]);
        DB::table('products')->where('category_id', 61)->update(['category_id' => 55]);

        // Remove merged categories
        DB::table('categories')->whereIn('id', [54, 61])->delete();

        // Rename "Laptop" → "Laptopa" (display name only, slug stays 'laptop')
        DB::table('categories')->where('id', 53)->update(['name' => 'Laptopa']);

        // Rename "Bokse" → "Bokse muzike"
        DB::table('categories')->where('id', 57)->update([
            'name' => 'Bokse muzike',
            'slug' => 'bokse-muzike',
        ]);
    }

    public function down(): void
    {
        DB::table('categories')->where('id', 57)->update(['name' => 'Bokse', 'slug' => 'bokse']);
        DB::table('categories')->where('id', 53)->update(['name' => 'Laptop']);
        DB::table('categories')->where('id', 55)->update(['name' => 'Custom Build PC', 'slug' => 'custom-build-pc']);

        DB::table('categories')->insert([
            ['id' => 54, 'name' => 'Monitor',    'slug' => 'monitor',    'parent_id' => 35, 'order' => 6,  'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 61, 'name' => 'Komponente', 'slug' => 'komponente', 'parent_id' => 35, 'order' => 13, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
};
