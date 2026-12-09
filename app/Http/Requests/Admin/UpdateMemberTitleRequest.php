<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** The route is Admin-only (controller middleware). */
class UpdateMemberTitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'member_title' => ['nullable', 'string', 'max:50'],
        ];
    }
}
