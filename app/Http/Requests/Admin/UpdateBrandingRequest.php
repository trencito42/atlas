<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('Admin');
    }

    public function rules(): array
    {
        // SVG is deliberately not accepted: it can carry scripts.
        $image = ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'];

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'locale' => ['required', 'string', Rule::in(array_keys(config('platform.locales', ['en' => 'English'])))],
            'show_powered_by' => ['sometimes', 'boolean'],
            'logo' => [...$image, 'dimensions:max_width=2000,max_height=2000'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico', 'max:512'],
            'social_image' => $image,
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
            'remove_social_image' => ['sometimes', 'boolean'],
        ];
    }
}
