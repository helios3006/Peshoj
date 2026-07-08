<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['femije-cizme-gome', 'femra-cizme-gome', 'meshkuj-cizme-gome'])
            ->delete();
    }

    public function down(): void
    {
        $femijeCizmeId = DB::table('categories')->where('slug', 'femije-cizme')->value('id');
        $femraCizmeId  = DB::table('categories')->where('slug', 'femra-cizme')->value('id');
        $meshkujCizmeId = DB::table('categories')->where('slug', 'meshkuj-cizme')->value('id');

        DB::table('categories')->insert([
            ['name' => 'Çizme Gome', 'slug' => 'femije-cizme-gome', 'parent_id' => $femijeCizmeId,  'order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Çizme Gome', 'slug' => 'femra-cizme-gome',  'parent_id' => $femraCizmeId,   'order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Çizme Gome', 'slug' => 'meshkuj-cizme-gome','parent_id' => $meshkujCizmeId, 'order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
};
