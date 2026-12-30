<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class SubscriptionPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // a payment is for a plan or for a message pack, never both
            'plan_id' => ['required_without:message_pack_id', 'prohibits:message_pack_id', 'nullable', Rule::exists('plans', 'id')->where('is_active', true)],
            'message_pack_id' => ['required_without:plan_id', 'nullable', Rule::exists('message_packs', 'id')->where('is_active', true)],
            'reference' => ['required', 'string', 'max:100'],
            'receipt' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'], // 4MB
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'plan_id.required' => __('custom.Please choose plan'),
            'plan_id.exists' => __('custom.Please choose plan'),
            'plan_id.prohibits' => __('custom.Please choose plan'),
            'message_pack_id.required_without' => __('custom.Please choose plan'),
            'message_pack_id.exists' => __('custom.Please choose plan'),

            'reference.required' => __('custom.Please enter the transfer reference'),
            'reference.max' => __('custom.Reference must not exceed 100 characters'),

            'receipt.required' => __('custom.Please upload the transfer receipt'),
            'receipt.image' => __('custom.The receipt must be an image'),
            'receipt.mimes' => __('custom.The receipt must be JPG, JPEG, PNG'),
            'receipt.max' => __('custom.The receipt size must not exceed 4 MB'),
        ];
    }
}
