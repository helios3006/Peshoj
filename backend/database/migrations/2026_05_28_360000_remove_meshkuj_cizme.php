<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')->where('slug', 'meshkuj-cizme')->delete();
    }

    public function down(): void
    {
        $kepuceId = DB::table('categories')->where('slug', 'meshkuj-kepuce')->value('id');

        DB::table('categories')->insert([
            'name' => 'Çizme', 'slug' => 'meshkuj-cizme', 'parent_id' => $kepuceId,
            'order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
};
