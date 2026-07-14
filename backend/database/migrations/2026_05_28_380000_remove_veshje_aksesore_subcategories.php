<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['femije-aksesoret', 'femra-aksesoret', 'meshkuj-aksesoret'])
            ->delete();
    }

    public function down(): void
    {
        $parents = [
            'femije-aksesoret' => 'femije-veshje',
            'femra-aksesoret'  => 'femra-veshje',
            'meshkuj-aksesoret' => 'meshkuj-veshje',
        ];

        foreach ($parents as $slug => $parentSlug) {
            $parentId = DB::table('categories')->where('slug', $parentSlug)->value('id');
            DB::table('categories')->insert([
                'name'       => 'Aksesorë',
                'slug'       => $slug,
                'parent_id'  => $parentId,
                'order'      => 10,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
