<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $elektroshtepiake = 34;

        $subcategories = [
            ['name' => 'Aspiratore',    'slug' => 'aspiratore'],
            ['name' => 'Makine Qethje', 'slug' => 'makine-qethje'],
        ];

        foreach ($subcategories as $i => $sub) {
            DB::table('categories')->insert([
                'name'       => $sub['name'],
                'slug'       => $sub['slug'],
                'parent_id'  => $elektroshtepiake,
                'order'      => 20 + $i,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('categories')->whereIn('slug', ['aspiratore', 'makine-qethje'])->delete();
    }
};
