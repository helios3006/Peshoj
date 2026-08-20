<?php

namespace App\Services\Copywriter;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Support\Collection;

/**
 * Shared prompt/schema construction for product copywriter services —
 * provider-specific classes (Anthropic, Gemini, ...) differ only in how
 * they call their respective API, not in what they ask it to do.
 */
trait BuildsCopywriterPrompt
{
    private function systemPrompt(): string
    {
        return 'You are a product marketing copywriter for an Albanian e-commerce price comparison '.
            'site (like PriceRunner). Write in Albanian. Ground every specific claim in the facts '.
            'given to you — do not invent specifications, measurements, or features that are not '.
            'present in the input. You may use well-known general knowledge about the product line '.
            '(e.g. what a stainless steel frame usually offers) only to add natural elaboration, never '.
            'to state a specific number or feature that was not given to you.';
    }

    private function buildPrompt(Product $product): string
    {
        $facts = array_filter([
            'Name' => $product->name,
            'Brand' => $product->brand,
            'Model' => $product->model,
            'Category' => $product->category->name ?? null,
            'Specifications' => $product->specifications
                ? json_encode($product->specifications, JSON_UNESCAPED_UNICODE)
                : null,
        ]);

        $factLines = collect($facts)
            ->map(fn ($value, $key) => "{$key}: {$value}")
            ->implode("\n");

        $storeDescriptions = $this->storeDescriptions($product);
        $sourcesBlock = $storeDescriptions->isNotEmpty()
            ? $storeDescriptions
                ->map(fn (string $description, string $store) => "--- {$store} ---\n{$description}")
                ->implode("\n\n")
            : null;

        $sourcesInstruction = match (true) {
            $storeDescriptions->count() > 1 => 'Several stores sell this exact product, each with their own listing '.
                'description below — cross-reference them for accuracy and synthesize an original description in '.
                "your own words. Don't copy any single one verbatim, and don't repeat a claim that only one store ".
                'makes unless it reads as a genuine spec rather than that store\'s own marketing flourish.',
            $storeDescriptions->count() === 1 => "One store's listing description for this product is given below — ".
                'use it as grounding, but write in your own words rather than paraphrasing it sentence-by-sentence.',
            default => 'No store listing description is available for this product — rely only on the facts above '.
                'and well-known general knowledge about the product line.',
        };

        $sourcesSection = $sourcesBlock !== null
            ? "\n\nStore listing descriptions (source material, not to be copied verbatim):\n{$sourcesBlock}"
            : '';

        return <<<PROMPT
            Write marketing copy for this product in the style of a price-comparison site's "product details" section:
            a clean product title, a 2-3 sentence intro paragraph (this also doubles as the short blurb shown at the top
            of the product page, so it must stand on its own and give a real sense of the product, not just one clause),
            4-6 short feature highlights, 2-4 themed sections each with a short heading and a paragraph elaborating on a real
            aspect of the product (only ones supported by the facts given — if a product has very few facts, write fewer,
            shorter sections rather than padding with fluff), and a short closing paragraph.

            TITLE RULES — read carefully:
            The clean title must contain ONLY the product type/name (if the raw name states one, e.g. "Furre" for an oven, "Lavastovilje Inkaso" for a built-in dishwasher), the brand, and — only when it is a genuinely recognizable product line or tier name that a shopper would recognize (e.g. "Galaxy S25 Ultra", "iPhone 13 Pro", "Velis Pro WiFi", "Pro Max", "SE") — that line/model name.
            Do NOT include an arbitrary internal SKU or model-variant code that means nothing to a shopper (e.g. "HAO 455C B", "XR250Z3", "WW90T4020CE", "DW60M6050BB/EO", "HPK 25403 XP5E1", "K2071014", "MS23K3513AK/OL") — that code belongs in the description or specifications, not the title. When unsure whether a code is a recognizable product line or just an internal SKU, leave it out.
            Strip everything else too: storage size, RAM, color, capacity (liters, kg, inches), screen size, condition words (used, new, refurbished), and any other spec figures.

            Examples:
            - "FURRE HOTPOINT HAO 455C B 71 LT" -> "Furre Hotpoint"
            - "Samsung Galaxy S25 Ultra 512GB Titanium Gray" -> "Samsung Galaxy S25 Ultra"
            - "CELULAR iPHONE 13 PRO - 6/128GB (USED)" -> "iPhone 13 Pro"
            - "LAVASTOVILJE INKASO SAMSUNG DW60M6050BB/EO 60 CM (3 SIRTARE)" -> "Lavastovilje Inkaso Samsung"
            - "LAVATRICE SAMSUNG WW90DG6U2FLEU4" -> "Lavatrice Samsung"
            - "FRIGORIFER HOTPOINT HPK 25403 XP5E1 (2m)" -> "Frigorifer Hotpoint"
            - "BOLIER ARISTON VELIS PRO WIFI 100" -> "Bolier Ariston Velis Pro WiFi"
            - "QERUESE PER PATATE TEFAL K2071014" -> "Qeruese për Patate Tefal"

            {$sourcesInstruction}

            Facts about the product:
            {$factLines}{$sourcesSection}
            PROMPT;
    }

    /**
     * Each store's own scraped description for this product, keyed by store
     * name and deduplicated by exact text — distinct from the legacy single
     * $product->description column (set once from whichever store's listing
     * created the product row, never updated since). Falls back to that
     * legacy column, labeled generically, for products scraped before
     * per-store descriptions existed.
     *
     * @return Collection<string, string>
     */
    private function storeDescriptions(Product $product): Collection
    {
        $seen = [];
        $descriptions = $product->prices
            ->loadMissing('store')
            ->filter(fn (ProductPrice $price) => filled($price->description))
            ->reject(function (ProductPrice $price) use (&$seen) {
                $key = trim($price->description);
                if (isset($seen[$key])) {
                    return true;
                }
                $seen[$key] = true;

                return false;
            })
            ->mapWithKeys(fn (ProductPrice $price) => [
                ($price->store->name ?? 'Unknown store') => trim((string) $price->description),
            ]);

        if ($descriptions->isNotEmpty()) {
            return $descriptions;
        }

        return filled($product->description)
            ? collect(['Original listing' => trim($product->description)])
            : collect();
    }

    /**
     * JSON Schema for the structured copy output, shared verbatim between
     * providers — both Anthropic's json_schema output config and Gemini's
     * responseSchema accept plain JSON Schema with lowercase type names.
     *
     * @return array<string, mixed>
     */
    private function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'intro' => ['type' => 'string'],
                'highlights' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
                'sections' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'heading' => ['type' => 'string'],
                            'body' => ['type' => 'string'],
                        ],
                        'required' => ['heading', 'body'],
                        'additionalProperties' => false,
                    ],
                ],
                'closing' => ['type' => 'string'],
            ],
            'required' => ['title', 'intro', 'highlights', 'sections', 'closing'],
            'additionalProperties' => false,
        ];
    }
}
