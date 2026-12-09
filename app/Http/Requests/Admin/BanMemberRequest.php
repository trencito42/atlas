<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Ban one member from the site. The route is Admin-only (controller middleware). */
class BanMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
            'until' => ['nullable', 'date', 'after:now'],
        ];
    }
}
