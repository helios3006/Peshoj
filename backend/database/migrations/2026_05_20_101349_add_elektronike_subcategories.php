<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $elektronike = 35;

        $subcategories = [
            ['name' => 'Telefona',          'slug' => 'telefona'],
            ['name' => 'Tableta',           'slug' => 'tableta'],
            ['name' => 'Smart Watches',     'slug' => 'smart-watches'],
            ['name' => 'Kufje',             'slug' => 'kufje'],
            ['name' => 'Laptop',            'slug' => 'laptop'],
            ['name' => 'Monitor',           'slug' => 'monitor'],
            ['name' => 'Custom Build PC',   'slug' => 'custom-build-pc'],
            ['name' => 'Printer & Scanner', 'slug' => 'printer-scanner'],
            ['name' => 'Bokse',             'slug' => 'bokse'],
            ['name' => 'Gaming',            'slug' => 'gaming'],
            ['name' => 'Scooters',          'slug' => 'scooters'],
            ['name' => 'Kamera',            'slug' => 'kamera'],
            ['name' => 'Komponente',        'slug' => 'komponente'],
            ['name' => 'Pajisje Rrjeti',    'slug' => 'pajisje-rrjeti'],
            ['name' => 'Televizor',         'slug' => 'televizor'],
            ['name' => 'Dron',              'slug' => 'dron'],
        ];

        foreach ($subcategories as $i => $sub) {
            DB::table('categories')->insert([
                'name'       => $sub['name'],
                'slug'       => $sub['slug'],
                'parent_id'  => $elektronike,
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
            'telefona', 'tableta', 'smart-watches', 'kufje', 'laptop',
            'monitor', 'custom-build-pc', 'printer-scanner', 'bokse',
            'gaming', 'scooters', 'kamera', 'komponente',
            'pajisje-rrjeti', 'televizor', 'dron',
        ])->delete();
    }
};
