<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['femije-taka-pumpe', 'femije-fustane', 'femije-salopete', 'femije-funde'])
            ->delete();

        DB::table('categories')
            ->where('slug', 'femije-bluza')
            ->update(['name' => 'Bluza']);
    }

    public function down(): void
    {
        $kepuceId = DB::table('categories')->where('slug', 'femije-kepuce')->value('id');
        $veshjeId = DB::table('categories')->where('slug', 'femije-veshje')->value('id');

        DB::table('categories')->insert([
            ['name' => 'Taka & Pumpe', 'slug' => 'femije-taka-pumpe', 'parent_id' => $kepuceId, 'order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Fustane',      'slug' => 'femije-fustane',    'parent_id' => $veshjeId, 'order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Salopete',     'slug' => 'femije-salopete',   'parent_id' => $veshjeId, 'order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Funde',        'slug' => 'femije-funde',      'parent_id' => $veshjeId, 'order' => 5, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('categories')
            ->where('slug', 'femije-bluza')
            ->update(['name' => 'Bluza & Tops']);
    }
};
