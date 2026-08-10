<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates PriceComparison's own webhook contract for partner price/stock
 * push updates — partners are asked to conform to this shape rather than
 * each shipping their native format, so PartnerWebhookController and
 * PartnerProductSyncService stay store-agnostic. Signature verification
 * happens earlier, in VerifyPartnerWebhookSignature.
 */
class PartnerWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * This is a machine-to-machine webhook, not a browser form — a partner's
     * HTTP client won't necessarily send "Accept: application/json", and
     * FormRequest's default failedValidation() redirects (302) in that case
     * rather than returning JSON. Always respond with JSON instead.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string', 'max:255'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.original_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.currency' => ['nullable', 'string', 'size:3'],
            'items.*.product_url' => ['required', 'string', 'max:2048'],
            'items.*.category_slug' => ['required', 'string', 'max:255'],
            'items.*.brand' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.stock_status' => ['nullable', 'string', 'in:in_stock,out_of_stock,limited_stock,unknown'],
        ];
    }
}
