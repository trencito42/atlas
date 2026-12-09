<?php

namespace App\Http\Requests\Admin;

use App\Services\Members\MemberRoles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Assign or remove one site role. The routes are Admin-only (controller middleware). */
class MemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(MemberRoles::ROLES)],
        ];
    }
}
