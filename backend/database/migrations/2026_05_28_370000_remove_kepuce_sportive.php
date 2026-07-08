<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['femije-kepuce-sportive', 'femra-kepuce-sportive', 'meshkuj-kepuce-sportive'])
            ->delete();
    }

    public function down(): void
    {
        $genders = ['femije', 'femra', 'meshkuj'];
        foreach ($genders as $gender) {
            $parentId = DB::table('categories')->where('slug', "{$gender}-kepuce")->value('id');
            DB::table('categories')->insert([
                'name' => 'Këpucë Sportive', 'slug' => "{$gender}-kepuce-sportive",
                'parent_id' => $parentId, 'order' => 3, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
};
