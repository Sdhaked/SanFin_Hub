<?php

namespace App\Http\Requests;

use App\Models\Entity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entity = $this->route('entity');

        return $entity instanceof Entity
            && $this->user()?->entities()->whereKey($entity->getKey())->exists() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'invoice_prefix' => strtoupper(trim((string) $this->input('invoice_prefix'))),
            'is_active' => $this->boolean('is_active'),
            'remove_logo' => $this->boolean('remove_logo'),
        ]);
    }

    public function rules(): array
    {
        /** @var Entity $entity */
        $entity = $this->route('entity');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('entities', 'name')->ignore($entity),
            ],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(?=.*\d)[0-9\s()+.\-]+$/'],
            'billing_address' => ['nullable', 'string', 'max:2000'],
            'invoice_prefix' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                Rule::unique('entities', 'invoice_prefix')->ignore($entity),
            ],
            'is_active' => ['required', 'boolean'],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=32,min_height=32,max_width=3000,max_height=3000',
            ],
            'remove_logo' => [
                'required',
                'boolean',
                Rule::prohibitedIf(fn (): bool => $this->hasFile('logo') && $this->boolean('remove_logo')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number may contain digits, spaces, +, -, dots, and brackets.',
            'invoice_prefix.regex' => 'The invoice prefix may contain uppercase letters, numbers, hyphens, and underscores.',
            'logo.dimensions' => 'The logo must be between 32 x 32 and 3000 x 3000 pixels.',
            'remove_logo.prohibited' => 'Choose either a replacement logo or remove the current logo, not both.',
        ];
    }
}
