<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Override;

class MarketplaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            "quantity" => ["required", "integer", "min:1", "max:1000000"],
            "note" => ["nullable", "string", "max:1000"],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            "quantity.required" => __("custom.Please enter the quantity"),
            "quantity.integer" => __("custom.Please enter a valid quantity"),
            "quantity.min" => __("custom.Please enter a valid quantity"),
            "note.max" => __("custom.Note is too long"),
        ];
    }
}
