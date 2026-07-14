<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $bukuria = 39;

        $subcategories = [
            ['name' => 'Fytyra',                'slug' => 'fytyra'],
            ['name' => 'Floket',                'slug' => 'floket'],
            ['name' => 'Trupi',                 'slug' => 'trupi'],
            ['name' => 'Makeup',                'slug' => 'makeup'],
            ['name' => 'Mbrojtje nga dielli',   'slug' => 'mbrojtje-nga-dielli'],
            ['name' => 'Farmaci',               'slug' => 'farmaci'],
            ['name' => 'Suplemente-Vitamina',   'slug' => 'suplemente-vitamina'],
            ['name' => 'Nena dhe femija',        'slug' => 'nena-dhe-femija'],
        ];

        foreach ($subcategories as $i => $sub) {
            DB::table('categories')->insert([
                'name'       => $sub['name'],
                'slug'       => $sub['slug'],
                'parent_id'  => $bukuria,
                'order'      => $i + 1,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('categories')->whereIn('slug', [
            'fytyra', 'floket', 'trupi', 'makeup',
            'mbrojtje-nga-dielli', 'farmaci',
            'suplemente-vitamina', 'nena-dhe-femija',
        ])->delete();
    }
};
