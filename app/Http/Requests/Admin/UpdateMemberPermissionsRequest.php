<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** A member's personal permissions. The route is Admin-only (controller middleware). */
class UpdateMemberPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable', 'string', 'max:100'],
        ];
    }
}
