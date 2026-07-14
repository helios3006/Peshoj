<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Map of English slug suffix → [Albanian name, Albanian slug suffix]
     * Applies to all 3 gender prefixes: meshkuj, femra, femije
     */
    private array $leaves = [
        // Kepuce group
        'shoes'            => ['Këpucë',            'kepuce-te-lehta'],
        'boots'            => ['Çizme',              'cizme'],
        'heels-pumps'      => ['Taka & Pumpe',       'taka-pumpe'],
        'low-shoes'        => ['Mokasina',            'mokasina'],
        'slippers-sandals' => ['Shlapë & Sandale',   'shlape-sandale'],
        'sport-shoes'      => ['Këpucë Sportive',    'kepuce-sportive'],
        'trainers'         => ['Atlete',              'atlete'],
        'wellingtons'      => ['Çizme Gome',          'cizme-gome'],
        // Aksesore group
        'bags'             => ['Çanta',               'canta'],
        'jewellery'        => ['Bizhuteri',            'bizhuteri'],
        'luggage'          => ['Valixhe',              'valixhe'],
        // Veshje group
        'accessories'      => ['Aksesorë',            'aksesoret'],
        'dresses'          => ['Fustane',              'fustane'],
        'jumpsuits-overalls' => ['Salopete',          'salopete'],
        'outerwear'        => ['Veshje të Jashtme',   'veshje-jashme'],
        'skirts'           => ['Funde',                'funde'],
        'suits'            => ['Kostume',              'kostume'],
        'swimmingwear'     => ['Kostume Banje',        'kostume-banje'],
        'tops'             => ['Bluza & Tops',         'bluza'],
        'trousers-shorts'  => ['Pantallona & Shorte',  'pantallona'],
        'underwear'        => ['Të Brendshme',         'te-brendshme'],
        'socks'            => ['Çorape',               'corape'],
    ];

    private array $genders = ['meshkuj', 'femra', 'femije'];

    public function up(): void
    {
        foreach ($this->genders as $gender) {
            foreach ($this->leaves as $oldSuffix => [$albanianName, $albanianSuffix]) {
                DB::table('categories')
                    ->where('slug', "{$gender}-{$oldSuffix}")
                    ->update([
                        'name' => $albanianName,
                        'slug' => "{$gender}-{$albanianSuffix}",
                    ]);
            }
        }
    }

    public function down(): void
    {
        $englishNames = [
            'shoes'            => 'Shoes',
            'boots'            => 'Boots',
            'heels-pumps'      => 'Heels & Pumps',
            'low-shoes'        => 'Low Shoes',
            'slippers-sandals' => 'Slippers & Sandals',
            'sport-shoes'      => 'Sport Shoes',
            'trainers'         => 'Trainers',
            'wellingtons'      => 'Wellingtons',
            'bags'             => 'Bags',
            'jewellery'        => 'Jewellery',
            'luggage'          => 'Luggage',
            'accessories'      => 'Accessories',
            'dresses'          => 'Dresses',
            'jumpsuits-overalls' => 'Jumpsuits & Overalls',
            'outerwear'        => 'Outerwear',
            'skirts'           => 'Skirts',
            'suits'            => 'Suits',
            'swimmingwear'     => 'Swimmingwear',
            'tops'             => 'Tops',
            'trousers-shorts'  => 'Trousers & Shorts',
            'underwear'        => 'Underwear',
            'socks'            => 'Socks',
        ];

        foreach ($this->genders as $gender) {
            foreach ($this->leaves as $oldSuffix => [, $albanianSuffix]) {
                DB::table('categories')
                    ->where('slug', "{$gender}-{$albanianSuffix}")
                    ->update([
                        'name' => $englishNames[$oldSuffix],
                        'slug' => "{$gender}-{$oldSuffix}",
                    ]);
            }
        }
    }
};
