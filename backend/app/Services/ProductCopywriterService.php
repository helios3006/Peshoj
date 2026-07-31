<?php

namespace App\Services;

use Anthropic\Client;
use App\Models\Product;
use JsonException;
use RuntimeException;

class ProductCopywriterService
{
    public function __construct(private readonly Client $client) {}

    /**
     * Generate structured marketing copy for a product, grounded in its own
     * scraped data (name, brand, specifications, existing description) so the
     * model elaborates rather than invents specs it wasn't given.
     *
     * @return array{intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string}
     */
    public function generate(Product $product): array
    {
        $message = $this->client->messages->create(
            model: 'claude-haiku-4-5',
            maxTokens: 2000,
            system: [
                [
                    'type' => 'text',
                    'text' => 'You are a product marketing copywriter for an Albanian e-commerce price comparison '.
                        'site (like PriceRunner). Write in Albanian. Ground every specific claim in the facts '.
                        'given to you — do not invent specifications, measurements, or features that are not '.
                        'present in the input. You may use well-known general knowledge about the product line '.
                        '(e.g. what a stainless steel frame usually offers) only to add natural elaboration, never '.
                        'to state a specific number or feature that was not given to you.',
                ],
            ],
            messages: [
                ['role' => 'user', 'content' => $this->buildPrompt($product)],
            ],
            outputConfig: [
                'format' => [
                    'type' => 'json_schema',
                    'schema' => $this->outputSchema(),
                ],
            ],
        );

        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json = $block->text;
                break;
            }
        }

        if ($json === null) {
            throw new RuntimeException('Anthropic response contained no text block.');
        }

        try {
            /** @var array{intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string} $decoded */
            $decoded = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Anthropic response was not valid JSON: '.$e->getMessage(), previous: $e);
        }

        return $decoded;
    }

    private function buildPrompt(Product $product): string
    {
        $facts = array_filter([
            'Name' => $product->name,
            'Brand' => $product->brand,
            'Model' => $product->model,
            'Category' => $product->category->name ?? null,
            'Existing description' => $product->description,
            'Specifications' => $product->specifications
                ? json_encode($product->specifications, JSON_UNESCAPED_UNICODE)
                : null,
        ]);

        $factLines = collect($facts)
            ->map(fn ($value, $key) => "{$key}: {$value}")
            ->implode("\n");

        return <<<PROMPT
            Write marketing copy for this product, in the style of a price-comparison site's "product details"
            section: a short intro paragraph, 4-6 short feature highlights, 2-4 themed sections each with a short
            heading and a paragraph elaborating on a real aspect of the product (only ones supported by the facts
            below), and a short closing paragraph.

            Facts about the product:
            {$factLines}
            PROMPT;
    }

    /**
     * @return array<string, mixed>
     */
    private function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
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
            'required' => ['intro', 'highlights', 'sections', 'closing'],
            'additionalProperties' => false,
        ];
    }
}
