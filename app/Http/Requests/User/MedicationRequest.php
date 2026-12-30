<?php

namespace App\Http\Requests\User;

use App\Models\Medication;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class MedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    #[Override]
    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(["name" => Medication::normalizeName($this->name)]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => ["required", "string", "max:255", function (string $attribute, mixed $value, \Closure $fail) {
                // Same name (any letter case) in the pharmacy's own list or in the shared list added by the admin
                $existing = Medication::findVisibleByName(
                    auth("web")->user()->tenant_id,
                    $value,
                    $this->route("medication")?->id
                );

                if ($existing) {
                    $fail($existing->isShared()
                        ? __("custom.This medication already exists, it is available to all pharmacies")
                        : __("custom.This medication already exists in your list"));
                }
            }],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            "name.required" => __("custom.Please enter name"),
            "name.string" => __("custom.Please enter valid name"),
            "name.max" => __("custom.Name must not exceed 200 charachters"),
        ];
    }
}
