<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Remove meshkuj-only leaf categories
        DB::table('categories')
            ->whereIn('slug', ['meshkuj-taka-pumpe', 'meshkuj-fustane', 'meshkuj-salopete', 'meshkuj-funde'])
            ->delete();

        // Rename "Bluza & Tops" → "Bluza" for meshkuj only
        DB::table('categories')
            ->where('slug', 'meshkuj-bluza')
            ->update(['name' => 'Bluza']);
    }

    public function down(): void
    {
        // Restore deleted categories (re-insert under their parent groups)
        $kepuceId = DB::table('categories')->where('slug', 'meshkuj-kepuce')->value('id');
        $veshjeId = DB::table('categories')->where('slug', 'meshkuj-veshje')->value('id');

        DB::table('categories')->insert([
            ['name' => 'Taka & Pumpe', 'slug' => 'meshkuj-taka-pumpe', 'parent_id' => $kepuceId, 'order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Fustane',       'slug' => 'meshkuj-fustane',    'parent_id' => $veshjeId, 'order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Salopete',      'slug' => 'meshkuj-salopete',   'parent_id' => $veshjeId, 'order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Funde',         'slug' => 'meshkuj-funde',      'parent_id' => $veshjeId, 'order' => 5, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('categories')
            ->where('slug', 'meshkuj-bluza')
            ->update(['name' => 'Bluza & Tops']);
    }
};
