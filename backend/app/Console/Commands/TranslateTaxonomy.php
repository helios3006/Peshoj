<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Store;
use App\Services\TranslationService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Translates the small, slow-changing reference data — category names and
 * descriptions, store descriptions — into English.
 *
 * Unlike products:translate this needs no --limit guard: the whole catalog of
 * categories and stores is a couple of hundred rows, a handful of API calls,
 * and it only needs re-running when a category or store is added.
 */
class TranslateTaxonomy extends Command
{
    protected $signature = 'taxonomy:translate
        {--force : Re-translate rows that already have a translation}';

    protected $description = 'Translate category names/descriptions and store descriptions into English.';

    public function handle(TranslationService $translator): int
    {
        $force = (bool) $this->option('force');

        $failed = $this->translateCategoryNames($translator, $force);
        $failed += $this->translateFreeText($translator, $force);

        if ($failed > 0) {
            $this->warn("Completed with {$failed} failure(s).");

            return self::FAILURE;
        }

        $this->info('Taxonomy translation complete.');

        return self::SUCCESS;
    }

    private function translateCategoryNames(TranslationService $translator, bool $force): int
    {
        $query = Category::query();
        if (! $force) {
            $query->whereNull('name_en');
        }

        $categories = $query->get();

        if ($categories->isEmpty()) {
            $this->info('No untranslated category names.');

            return 0;
        }

        $this->info("Translating {$categories->count()} category name(s)...");

        $failed = 0;

        foreach ($categories->chunk(TranslationService::NAME_BATCH_SIZE) as $chunk) {
            try {
                $results = $translator->translateNames(
                    $chunk->mapWithKeys(fn (Category $category) => [$category->id => $category->name])
                );

                foreach ($chunk as $category) {
                    $english = $results->get($category->id);
                    if ($english === null) {
                        $failed++;
                        $this->warn("No translation returned for category [{$category->id}] {$category->name}");

                        continue;
                    }

                    $category->update(['name_en' => $english]);
                    $this->line("  {$category->name} -> {$english}");
                }
            } catch (Throwable $e) {
                $failed += $chunk->count();
                $this->warn("Category batch failed: {$e->getMessage()}");
            }
        }

        return $failed;
    }

    /**
     * Category and store descriptions are long-form, so each is translated on
     * its own call rather than batched like names.
     */
    private function translateFreeText(TranslationService $translator, bool $force): int
    {
        $failed = 0;

        /** @var array<int, array{label: string, rows: \Illuminate\Support\Collection<int, Category|Store>}> $groups */
        $groups = [
            [
                'label' => 'category description',
                'rows' => Category::query()
                    ->whereNotNull('description')
                    ->when(! $force, fn ($q) => $q->whereNull('description_en'))
                    ->get(),
            ],
            [
                'label' => 'store description',
                'rows' => Store::query()
                    ->whereNotNull('description')
                    ->when(! $force, fn ($q) => $q->whereNull('description_en'))
                    ->get(),
            ],
        ];

        foreach ($groups as $group) {
            if ($group['rows']->isEmpty()) {
                continue;
            }

            $this->info("Translating {$group['rows']->count()} {$group['label']}(s)...");

            foreach ($group['rows'] as $row) {
                try {
                    $row->update(['description_en' => $translator->translateText($row->description)]);
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("Failed {$group['label']} [{$row->id}]: {$e->getMessage()}");
                }
            }
        }

        return $failed;
    }
}
