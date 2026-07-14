<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['meshkuj-shlape-sandale', 'femra-shlape-sandale', 'femije-shlape-sandale'])
            ->get()
            ->each(function ($cat) {
                $newSlug = str_replace('shlape-sandale', 'shapka-sandale', $cat->slug);
                DB::table('categories')->where('id', $cat->id)->update([
                    'name' => 'Shapka & Sandale',
                    'slug' => $newSlug,
                ]);
            });
    }

    public function down(): void
    {
        DB::table('categories')
            ->whereIn('slug', ['meshkuj-shapka-sandale', 'femra-shapka-sandale', 'femije-shapka-sandale'])
            ->get()
            ->each(function ($cat) {
                $oldSlug = str_replace('shapka-sandale', 'shlape-sandale', $cat->slug);
                DB::table('categories')->where('id', $cat->id)->update([
                    'name' => 'Shlapë & Sandale',
                    'slug' => $oldSlug,
                ]);
            });
    }
};
