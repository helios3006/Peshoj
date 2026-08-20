<?php

namespace App\Services;

use App\Contracts\ProductCopywriter;
use App\Exceptions\GeminiQuotaExhaustedException;
use App\Models\Product;
use App\Services\Copywriter\BuildsCopywriterPrompt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;

class GeminiCopywriterService implements ProductCopywriter
{
    use BuildsCopywriterPrompt;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function generate(Product $product): array
    {
        $response = Http::baseUrl('https://generativelanguage.googleapis.com/v1beta')
            ->timeout(60)
            // Gemini's "high demand" 503 can persist well past what's worth
            // waiting out inline (observed >60s) — fail fast with a couple of
            // short retries rather than blocking the batch per-product. A
            // product that fails here simply stays eligible (ai_description_
            // generated_at is never set) and gets picked up by re-running the
            // command, so multiple short command passes beat one slow pass.
            //
            // ConnectionException (DNS failures, dropped TLS connections,
            // timeouts) is retried too — under several concurrent workers
            // these transient network blips were observed to be far more
            // common than 429/503s, and unlike those, a ConnectionException
            // has no HTTP response at all, so it was previously not retried
            // and failed the product outright on the first hiccup.
            //
            // A 429 for the daily per-key quota is deliberately excluded —
            // observed to persist for hours ("retry in 15h"), so retrying it
            // just burns more of the same exhausted quota for nothing. See
            // isDailyQuotaExceeded().
            ->retry(
                2,
                fn (int $attempt) => 1000 * 2 ** $attempt,
                fn (\Throwable $exception) => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && in_array($exception->response->status(), [429, 503], strict: true)
                        && ! $this->isDailyQuotaExceeded($exception->response)),
                throw: false,
            )
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post("/models/{$this->model}:generateContent", [
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $this->buildPrompt($product)]]],
                ],
                'systemInstruction' => [
                    'parts' => [['text' => $this->systemPrompt()]],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => $this->geminiSchema($this->outputSchema()),
                ],
            ]);

        return $this->decode($response);
    }

    /**
     * Gemini's Schema type is a restricted subset of JSON Schema — notably it
     * rejects `additionalProperties`, which the shared outputSchema() sets
     * for Anthropic's stricter json_schema validation. Strip it recursively
     * rather than forking the whole schema between providers.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function geminiSchema(array $schema): array
    {
        unset($schema['additionalProperties']);

        foreach (['properties'] as $key) {
            if (isset($schema[$key]) && is_array($schema[$key])) {
                $schema[$key] = array_map(fn (array $s) => $this->geminiSchema($s), $schema[$key]);
            }
        }

        if (isset($schema['items']) && is_array($schema['items'])) {
            $schema['items'] = $this->geminiSchema($schema['items']);
        }

        return $schema;
    }

    /**
     * Whether a 429 response is specifically the per-key daily request quota
     * (as opposed to a transient per-minute burst limit) — identified by
     * Gemini's own "generate_requests_per_model_per_day" quota metric name
     * in the error body.
     */
    private function isDailyQuotaExceeded(Response $response): bool
    {
        return $response->status() === 429
            && str_contains($response->body(), 'requests_per_model_per_day');
    }

    /**
     * @return array{title: string, intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string}
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = $response->json('error.message') ?? $response->body();

            if ($this->isDailyQuotaExceeded($response)) {
                throw new GeminiQuotaExhaustedException("Gemini daily quota exhausted: {$message}");
            }

            throw new RuntimeException("Gemini API error ({$response->status()}): {$message}");
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (! is_string($text) || $text === '') {
            throw new RuntimeException('Gemini response contained no text part.');
        }

        try {
            /** @var array{title: string, intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string} $decoded */
            $decoded = json_decode($text, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Gemini response was not valid JSON: '.$e->getMessage(), previous: $e);
        }

        return $decoded;
    }
}
