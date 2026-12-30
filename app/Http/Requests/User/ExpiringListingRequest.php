<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Override;

class ExpiringListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            "medication_name" => ["required", "string", "max:255"],
            "sale_price" => ["required", "numeric", "min:0.01", "max:99999999"],
            "quantity" => ["required", "integer", "min:1", "max:1000000"],
            "expiry_date" => ["required", "date", "after_or_equal:today"],
            "status" => ["sometimes", "in:active,cancelled"],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            "medication_name.required" => __("custom.Please enter medication name"),
            "medication_name.max" => __("custom.Name must not exceed 200 charachters"),
            "sale_price.required" => __("custom.Please enter the sale price"),
            "sale_price.numeric" => __("custom.Please enter a valid price"),
            "sale_price.min" => __("custom.Please enter a valid price"),
            "quantity.required" => __("custom.Please enter the quantity"),
            "quantity.integer" => __("custom.Please enter a valid quantity"),
            "quantity.min" => __("custom.Please enter a valid quantity"),
            "expiry_date.required" => __("custom.Please enter the expiry date"),
            "expiry_date.date" => __("custom.Please enter a valid date"),
            "expiry_date.after_or_equal" => __("custom.Expiry date cannot be in the past"),
            "status.in" => __("custom.Please choose status"),
        ];
    }
}
