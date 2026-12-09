<?php

namespace App\Http\Requests\Admin;

use App\Services\Members\MemberRoles;
use App\Support\Username;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The member editor (admin.users.update). The route is Admin-only (controller middleware). */
class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => Username::rules($userId),
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'member_title' => ['nullable', 'string', 'max:50'],
            'total_xp' => ['nullable', 'integer', 'min:0'],
            'user_permissions' => ['nullable', 'array'],
            'user_permissions.*' => ['nullable', 'string', 'max:100'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in(MemberRoles::ROLES)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Usernames may only contain letters, numbers, spaces, dashes, underscores, and periods.',
            'name.not_regex' => 'This username is not allowed.',
        ];
    }
}
