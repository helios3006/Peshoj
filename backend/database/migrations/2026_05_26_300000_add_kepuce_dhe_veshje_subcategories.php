<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $groups = [
            'kepuce'   => [
                'name'  => 'Kepuce',
                'order' => 1,
                'items' => [
                    ['name' => 'Shoes',              'slug' => 'shoes',            'order' => 1],
                    ['name' => 'Boots',              'slug' => 'boots',            'order' => 2],
                    ['name' => 'Heels & Pumps',      'slug' => 'heels-pumps',      'order' => 3],
                    ['name' => 'Low Shoes',          'slug' => 'low-shoes',        'order' => 4],
                    ['name' => 'Slippers & Sandals', 'slug' => 'slippers-sandals', 'order' => 5],
                    ['name' => 'Sport Shoes',        'slug' => 'sport-shoes',      'order' => 6],
                    ['name' => 'Trainers',           'slug' => 'trainers',         'order' => 7],
                    ['name' => 'Wellingtons',        'slug' => 'wellingtons',      'order' => 8],
                ],
            ],
            'aksesore' => [
                'name'  => 'Aksesore',
                'order' => 2,
                'items' => [
                    ['name' => 'Bags',      'slug' => 'bags',      'order' => 1],
                    ['name' => 'Jewellery', 'slug' => 'jewellery', 'order' => 2],
                    ['name' => 'Luggage',   'slug' => 'luggage',   'order' => 3],
                ],
            ],
            'veshje'   => [
                'name'  => 'Veshje',
                'order' => 3,
                'items' => [
                    ['name' => 'Accessories',          'slug' => 'accessories',      'order' => 1],
                    ['name' => 'Dresses',              'slug' => 'dresses',          'order' => 2],
                    ['name' => 'Jumpsuits & Overalls',  'slug' => 'jumpsuits-overalls', 'order' => 3],
                    ['name' => 'Outerwear',            'slug' => 'outerwear',        'order' => 4],
                    ['name' => 'Skirts',               'slug' => 'skirts',           'order' => 5],
                    ['name' => 'Suits',                'slug' => 'suits',            'order' => 6],
                    ['name' => 'Swimmingwear',         'slug' => 'swimmingwear',     'order' => 7],
                    ['name' => 'Tops',                 'slug' => 'tops',             'order' => 8],
                    ['name' => 'Trousers & Shorts',    'slug' => 'trousers-shorts',  'order' => 9],
                    ['name' => 'Underwear',            'slug' => 'underwear',        'order' => 10],
                    ['name' => 'Socks',                'slug' => 'socks',            'order' => 11],
                ],
            ],
        ];

        $genders = DB::table('categories')
            ->whereIn('slug', ['meshkuj', 'femra', 'femije'])
            ->get(['id', 'slug']);

        $now = now();

        foreach ($genders as $gender) {
            foreach ($groups as $groupKey => $group) {
                $groupSlug = "{$gender->slug}-{$groupKey}";

                $groupId = DB::table('categories')->insertGetId([
                    'name'       => $group['name'],
                    'slug'       => $groupSlug,
                    'parent_id'  => $gender->id,
                    'order'      => $group['order'],
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($group['items'] as $item) {
                    DB::table('categories')->insert([
                        'name'       => $item['name'],
                        'slug'       => "{$gender->slug}-{$item['slug']}",
                        'parent_id'  => $groupId,
                        'order'      => $item['order'],
                        'is_active'  => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $groupKeys = ['kepuce', 'aksesore', 'veshje'];
        $itemKeys  = [
            'shoes', 'boots', 'heels-pumps', 'low-shoes', 'slippers-sandals',
            'sport-shoes', 'trainers', 'wellingtons',
            'bags', 'jewellery', 'luggage',
            'accessories', 'dresses', 'jumpsuits-overalls', 'outerwear', 'skirts',
            'suits', 'swimmingwear', 'tops', 'trousers-shorts', 'underwear', 'socks',
        ];

        $slugs = [];
        foreach (['meshkuj', 'femra', 'femije'] as $prefix) {
            foreach ($groupKeys as $g) {
                $slugs[] = "{$prefix}-{$g}";
            }
            foreach ($itemKeys as $i) {
                $slugs[] = "{$prefix}-{$i}";
            }
        }

        DB::table('categories')->whereIn('slug', $slugs)->delete();
    }
};
