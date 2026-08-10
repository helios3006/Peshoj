<?php

namespace App\Http\Requests;

use App\Enums\PriceAlertType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PriceAlertStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'alert_type' => ['required', Rule::enum(PriceAlertType::class)],
            'condition' => ['sometimes', Rule::in(['below', 'below_or_equal'])],
            'target_price' => ['required_if:alert_type,target_price', 'numeric', 'min:0'],
            'min_price_reduction' => ['required_if:alert_type,price_drop', 'numeric', 'min:0.01'],
        ];
    }
}
