<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The route (Admin\MemberModerationController, role:Admin) authorises; this validates. */
class BulkMemberActionRequest extends FormRequest
{
    public const ACTIONS = [
        'verify' => 'Mark e-mail as verified',
        'unverify' => 'Mark e-mail as unverified',
        'ban' => 'Ban from the site',
        'unban' => 'Lift site ban',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(array_keys(self::ACTIONS))],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }
}
