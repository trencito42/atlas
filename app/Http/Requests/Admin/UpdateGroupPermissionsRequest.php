<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Route middleware (admin.access → AdminCapabilities: manage_groups) authorises; this validates. */
class UpdateGroupPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Groups whose column was on the page; only these are changed.
            'groups' => ['required', 'array'],
            'groups.*' => ['integer'],
            'grants' => ['nullable', 'array'],
            'grants.*' => ['array'],
            'grants.*.*' => ['string', 'max:100'],
        ];
    }
}
