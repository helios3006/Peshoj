<?php

namespace App\Services;

use Anthropic\Client;
use Illuminate\Support\Collection;
use JsonException;
use RuntimeException;

/**
 * Albanian -> English translation for catalog text (product names, category
 * names, store and product descriptions).
 *
 * Translating one product name per API call would mean 76k calls, so strings
 * are sent in batches and matched back by index. The model is instructed to
 * leave brand names, model codes and spec figures untouched, since a large
 * share of the catalog ("TV HAIER 55\" H55S80GUX") is already
 * language-neutral and "translating" it would corrupt it.
 */
class TranslationService
{
    /**
     * Batch size for short strings (names). Large enough to keep the call
     * count down, small enough that one malformed response only costs a
     * bounded number of rows and the output stays well inside max_tokens.
     */
    public const NAME_BATCH_SIZE = 40;

    public function __construct(private readonly Client $client) {}

    /**
     * Translate a batch of short strings (product or category names).
     *
     * Returns translations keyed by the same keys as the input, so callers
     * can map results back to model IDs. Keys the model fails to return are
     * omitted rather than guessed — the caller decides whether to retry or
     * leave the row untranslated.
     *
     * @template TKey of array-key
     *
     * @param  Collection<TKey, string>  $strings  keyed by caller's identifier
     * @return Collection<TKey, string>
     */
    public function translateNames(Collection $strings): Collection
    {
        if ($strings->isEmpty()) {
            return collect();
        }

        // The model echoes back positional indices, not the caller's keys —
        // keys may be arbitrary DB ids and asking the model to reproduce them
        // exactly is a needless failure mode.
        $keys = $strings->keys()->all();
        $values = $strings->values()->all();

        $numbered = collect($values)
            ->map(fn (string $text, int $i) => "{$i}. {$text}")
            ->implode("\n");

        $decoded = $this->call(
            system: 'You translate Albanian e-commerce product and category names into English. '.
                'You are given a numbered list and must return a translation for every index.',
            prompt: <<<PROMPT
                Translate each of the following Albanian e-commerce names into natural English.

                Rules:
                - Keep brand names, model numbers, SKU codes, and spec figures (sizes, capacities,
                  storage, colors expressed as codes) EXACTLY as they appear. Do not translate,
                  reorder, reformat, or "correct" them.
                - Many entries are already fully in English or are pure brand/model strings. Return
                  those completely unchanged rather than paraphrasing them.
                - Translate only the genuinely Albanian descriptive words (product type, material,
                  purpose), e.g. "Mbajtëse furçe dhëmbësh rrethore" -> "Round toothbrush holder".
                - Preserve the original capitalisation style of the entry: if the Albanian is in
                  ALL CAPS, the English should be too.
                - Never add words that describe the product beyond what the original says.

                Names to translate:
                {$numbered}
                PROMPT,
            schema: [
                'type' => 'object',
                'properties' => [
                    'translations' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'index' => ['type' => 'integer'],
                                'english' => ['type' => 'string'],
                            ],
                            'required' => ['index', 'english'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['translations'],
                'additionalProperties' => false,
            ],
            maxTokens: 8000,
        );

        $results = collect();
        foreach ($decoded['translations'] ?? [] as $item) {
            $index = $item['index'] ?? null;
            $english = trim((string) ($item['english'] ?? ''));

            // Guard against a hallucinated index pointing outside the batch,
            // which would otherwise write one product's name onto another.
            if (! is_int($index) || ! array_key_exists($index, $keys) || $english === '') {
                continue;
            }

            $results->put($keys[$index], $english);
        }

        return $results;
    }

    /**
     * Translate one product's AI description structure (title, intro,
     * highlights, sections, closing) as a unit, so terminology stays
     * consistent across the whole block.
     *
     * @param  array<string, mixed>  $aiDescription
     * @return array{title: string, intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string}
     */
    public function translateAiDescription(array $aiDescription): array
    {
        $json = json_encode($aiDescription, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        /** @var array{title: string, intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string} $decoded */
        $decoded = $this->call(
            system: 'You translate Albanian e-commerce marketing copy into natural English. '.
                'You translate faithfully: you never add claims, specifications, or features '.
                'that are not in the Albanian source, and never drop any that are.',
            prompt: <<<PROMPT
                Translate the following Albanian product copy into fluent, natural English.

                Rules:
                - Preserve the structure exactly: same number of highlights, same number of
                  sections, in the same order.
                - Keep brand names, model numbers and all spec figures exactly as they appear.
                - Write idiomatic marketing English, not a word-for-word calque.
                - Do not add or remove any factual claim.

                Albanian copy:
                {$json}
                PROMPT,
            schema: [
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
            ],
            maxTokens: 4000,
        );

        return $decoded;
    }

    /**
     * Translate a single free-text blob (a store or product description).
     */
    public function translateText(string $text): string
    {
        $decoded = $this->call(
            system: 'You translate Albanian e-commerce text into natural English, faithfully and '.
                'without adding or removing information.',
            prompt: "Translate the following Albanian text into fluent English. Keep brand names, ".
                "model numbers and spec figures exactly as they appear.\n\n{$text}",
            schema: [
                'type' => 'object',
                'properties' => [
                    'english' => ['type' => 'string'],
                ],
                'required' => ['english'],
                'additionalProperties' => false,
            ],
            maxTokens: 4000,
        );

        return trim((string) ($decoded['english'] ?? ''));
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function call(string $system, string $prompt, array $schema, int $maxTokens): array
    {
        $message = $this->client->messages->create(
            model: 'claude-haiku-4-5',
            maxTokens: $maxTokens,
            system: [
                ['type' => 'text', 'text' => $system],
            ],
            messages: [
                ['role' => 'user', 'content' => $prompt],
            ],
            outputConfig: [
                'format' => [
                    'type' => 'json_schema',
                    'schema' => $schema,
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
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Anthropic response was not valid JSON: '.$e->getMessage(), previous: $e);
        }

        return $decoded;
    }
}
