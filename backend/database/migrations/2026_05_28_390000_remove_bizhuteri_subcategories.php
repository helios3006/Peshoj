<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['femije-bizhuteri', 'femra-bizhuteri', 'meshkuj-bizhuteri'])
            ->delete();
    }

    public function down(): void
    {
        $genders = [
            'femije' => 87,
            'femra'  => 112,
            'meshkuj' => 137,
        ];

        foreach ($genders as $gender => $parentId) {
            DB::table('categories')->insert([
                'name'       => 'Bizhuteri',
                'slug'       => "{$gender}-bizhuteri",
                'parent_id'  => $parentId,
                'order'      => 5,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
