<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['citizen', 'company'])],
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:20', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],

            // Company only
            'company_name' => ['required_if:role,company', 'string', 'max:255'],
            'license_number' => ['required_if:role,company', 'string', 'unique:companies'],
            'coverage_areas' => ['required_if:role,company', 'array', 'min:1'],
            'coverage_areas.*' => ['string'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_description' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Please select account type',
            'company_name.required_if' => 'Company name is required',
            'license_number.required_if' => 'License number is required',
            'coverage_areas.required_if' => 'Please select at least one coverage area',
        ];
    }
}