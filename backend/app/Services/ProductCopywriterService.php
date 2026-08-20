<?php

namespace App\Services;

use Anthropic\Client;
use App\Contracts\ProductCopywriter;
use App\Models\Product;
use App\Services\Copywriter\BuildsCopywriterPrompt;
use JsonException;
use RuntimeException;

class ProductCopywriterService implements ProductCopywriter
{
    use BuildsCopywriterPrompt;

    public function __construct(private readonly Client $client) {}

    public function generate(Product $product): array
    {
        $message = $this->client->messages->create(
            model: 'claude-haiku-4-5',
            maxTokens: 2000,
            system: [
                [
                    'type' => 'text',
                    'text' => $this->systemPrompt(),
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
            /** @var array{title: string, intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string} $decoded */
            $decoded = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Anthropic response was not valid JSON: '.$e->getMessage(), previous: $e);
        }

        return $decoded;
    }
}
