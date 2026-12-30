<?php

namespace App\Http\Requests\User;

use App\Support\Governorates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Override;

class PharmacySignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Send the visitor back to the form on the landing page, not to the top of it.
     */
    #[Override]
    protected function getRedirectUrl(): string
    {
        return route('index', $this->only('plan')) . '#register';
    }

    public function rules(): array
    {
        return [
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('is_active', true)],
            'pharmacy_name' => ['required', 'string', 'max:255'],
            'purchasing_manager_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/', 'unique:tenants,phone'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'governorate' => ['required', Rule::in(Governorates::KEYS)],
            'area' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'], // 2MB
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'plan_id.required' => __('custom.Please choose plan'),
            'plan_id.exists' => __('custom.Please choose plan'),

            'pharmacy_name.required' => __('custom.Please enter the pharmacy name'),
            'pharmacy_name.max' => __('custom.Name must not exceed 200 charachters'),

            'purchasing_manager_name.required' => __('custom.Please enter the purchasing manager name'),
            'purchasing_manager_name.max' => __('custom.Name must not exceed 200 charachters'),

            'phone.required' => __('custom.Please enter phone number'),
            'phone.regex' => __('custom.Please enter valid egyptian phone number'),
            'phone.unique' => __('custom.This phone number is already in use'),

            'email.required' => __('custom.Please enter your email'),
            'email.email' => __('custom.Please enter a valid email'),
            'email.unique' => __('custom.This email is already in use'),

            'password.required' => __('custom.Please enter a password'),
            'password.min' => __('custom.Password must be at least 8 characters'),

            'governorate.required' => __('custom.Please choose the governorate'),
            'governorate.in' => __('custom.Please choose the governorate'),

            'area.required' => __('custom.Please enter the area'),
            'area.max' => __('custom.Name must not exceed 200 charachters'),

            'logo.image' => __('custom.The logo must be valid image'),
            'logo.mimes' => __('custom.The logo must be JPG, JPEG, PNG'),
            'logo.max' => __('custom.The logo size must not exceed 2 MB'),
        ];
    }
}
