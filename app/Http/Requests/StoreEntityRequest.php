<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreEntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $this->input('name'))) ?? '';

        $this->merge([
            'name' => $name,
            'slug' => Str::slug($name),
            'email' => $this->nullableString('email', lowercase: true),
            'phone' => $this->nullableString('phone'),
            'billing_address' => $this->nullableString('billing_address'),
            'invoice_prefix' => strtoupper(trim((string) $this->input('invoice_prefix'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('entities', 'name'),
            ],
            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('entities', 'slug'),
            ],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(?=.*\d)[0-9\s()+.\-]+$/'],
            'billing_address' => ['nullable', 'string', 'max:2000'],
            'invoice_prefix' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                Rule::unique('entities', 'invoice_prefix'),
            ],
            'is_active' => ['required', 'boolean'],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=32,min_height=32,max_width=3000,max_height=3000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.required' => 'Enter a company name that contains letters or numbers.',
            'slug.unique' => 'A company with the same URL identifier already exists. Use a more distinct company name.',
            'phone.regex' => 'The phone number may contain digits, spaces, +, -, dots, and brackets.',
            'invoice_prefix.regex' => 'The invoice prefix may contain uppercase letters, numbers, hyphens, and underscores.',
            'logo.dimensions' => 'The logo must be between 32 x 32 and 3000 x 3000 pixels.',
        ];
    }

    private function nullableString(string $key, bool $lowercase = false): ?string
    {
        $value = trim((string) $this->input($key));

        if ($value === '') {
            return null;
        }

        return $lowercase ? Str::lower($value) : $value;
    }
}
