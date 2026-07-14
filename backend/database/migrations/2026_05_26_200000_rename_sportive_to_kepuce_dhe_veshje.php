<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $parent = DB::table('categories')->where('slug', 'sportive')->first();
        if (! $parent) {
            return;
        }

        DB::table('categories')
            ->where('id', $parent->id)
            ->update([
                'name'       => 'Kepuce dhe Veshje',
                'slug'       => 'kepuce-dhe-veshje',
                'updated_at' => now(),
            ]);

        $subcategories = [
            ['name' => 'Meshkuj', 'slug' => 'meshkuj', 'order' => 1],
            ['name' => 'Femra',   'slug' => 'femra',   'order' => 2],
            ['name' => 'Femije',  'slug' => 'femije',  'order' => 3],
        ];

        $now = now();
        foreach ($subcategories as $sub) {
            DB::table('categories')->insert([
                'name'       => $sub['name'],
                'slug'       => $sub['slug'],
                'parent_id'  => $parent->id,
                'order'      => $sub['order'],
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('categories')->whereIn('slug', ['meshkuj', 'femra', 'femije'])->delete();

        DB::table('categories')
            ->where('slug', 'kepuce-dhe-veshje')
            ->update([
                'name'       => 'Sportive',
                'slug'       => 'sportive',
                'updated_at' => now(),
            ]);
    }
};
