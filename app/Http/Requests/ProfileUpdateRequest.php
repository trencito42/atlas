<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            // Only require name when the field is present (allows partial updates from other tabs)
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'], // Max 2MB
            'prefer_custom_avatar' => ['nullable', 'boolean'],

            // Appearance
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'theme_preference' => ['nullable', 'in:dark,light'],

            // Display preferences
            'member_title' => ['nullable', 'string', 'max:50'],
            'favorite_achievement_id' => [
                'nullable',
                'exists:achievements,id',
                function ($attribute, $value, $fail) {
                    if ($value && ! $this->user()->achievements()->where('achievements.id', $value)->exists()) {
                        $fail('You can only select achievements you have earned.');
                    }
                },
            ],
            'favorite_badge_id' => [
                'nullable',
                'exists:badges,id',
                function ($attribute, $value, $fail) {
                    if ($value && ! $this->user()->badges()->where('badges.id', $value)->exists()) {
                        $fail('You can only select badges you own.');
                    }
                },
            ],

            // Notification preferences
            'notify_topic_replies' => ['nullable', 'boolean'],
            'notify_private_messages' => ['nullable', 'boolean'],
            'notify_status_replies' => ['nullable', 'boolean'],
            'notify_status_likes' => ['nullable', 'boolean'],
            'notify_mentions' => ['nullable', 'boolean'],
            'notify_achievements' => ['nullable', 'boolean'],
            'notify_badges' => ['nullable', 'boolean'],
            'notify_announcements' => ['nullable', 'boolean'],
            'notify_server_updates' => ['nullable', 'boolean'],
            'notify_moderation' => ['nullable', 'boolean'],
            // (duplicates removed)
        ];
    }
}
