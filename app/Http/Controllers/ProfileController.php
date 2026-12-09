<?php
namespace App\Http\Controllers;
use App\Services\AuditLogger;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['achievements', 'badges', 'favoriteAchievement', 'favoriteBadge']);

        // Member title permission and requirement
        $postsCount = $user->posts()->count();
        $postsRequired = (int) (\App\Models\Setting::where('key', 'membertitle_posts_required')->value('value') ?? 0);
        $canEditMemberTitle = $user->hasGroupPermission('can_edit_membertitle') && $postsCount >= $postsRequired;

        return view('profile.edit', [
            'user' => $user,
            'memberTitlePostsRequired' => $postsRequired,
            'memberTitleCanEdit' => $canEditMemberTitle,
            'memberTitlePostsCount' => $postsCount,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $section = $request->input('section', 'profile');

        $updates = [];

        switch ($section) {
            case 'profile':
                // Basic profile fields
                foreach (['name','email','bio'] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $updates[$field] = $validated[$field];
                    }
                }

                // Member Title (respect permission and post requirement)
                $postsCount = $user->posts()->count();
                $postsRequired = (int) (\App\Models\Setting::where('key', 'membertitle_posts_required')->value('value') ?? 0);
                $canEditMemberTitle = $user->hasGroupPermission('can_edit_membertitle') && $postsCount >= $postsRequired;
                if ($canEditMemberTitle && array_key_exists('member_title', $validated)) {
                    $updates['member_title'] = $validated['member_title'];
                }

                // Avatar upload and preference
                if ($request->hasFile('avatar')) {
                    if ($user->avatar && $user->avatar !== '/images/default-avatar.png' && Storage::disk('public')->exists(str_replace('/storage/', '', $user->avatar))) {
                        Storage::disk('public')->delete(str_replace('/storage/', '', $user->avatar));
                    }
                    $avatarPath = $request->file('avatar')->store('avatars', 'public');
                    $updates['avatar'] = '/storage/' . $avatarPath;
                    $updates['prefer_custom_avatar'] = true; // using custom avatar now
                } else {
                    // Only touch this flag when present in this section
                    $updates['prefer_custom_avatar'] = $request->has('prefer_custom_avatar');
                }

                // Apply updates
                $user->fill($updates);
                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }
                $user->save();

                // Log profile update
                AuditLogger::logProfile('update', $user->id, [
                    'section' => 'profile',
                    'changes' => array_keys($updates),
                ], $request);
                break;

            case 'appearance':
                // Cover image
                if ($request->hasFile('cover_image')) {
                    if ($user->cover_image && Storage::disk('public')->exists(str_replace('/storage/', '', $user->cover_image))) {
                        Storage::disk('public')->delete(str_replace('/storage/', '', $user->cover_image));
                    }
                    $coverPath = $request->file('cover_image')->store('covers', 'public');
                    $updates['cover_image'] = '/storage/' . $coverPath;
                }
                // Theme preference
                if (array_key_exists('theme_preference', $validated)) {
                    $updates['theme_preference'] = $validated['theme_preference'];
                }
                $user->fill($updates)->save();

                // Log appearance update
                AuditLogger::logProfile('update', $user->id, [
                    'section' => 'appearance',
                    'changes' => array_keys($updates),
                ], $request);
                break;

            case 'notifications':
                // Only update notification flags present in this section
                $notifyFields = [
                    'notify_topic_replies',
                    'notify_private_messages',
                    'notify_status_replies',
                    'notify_status_likes',
                    'notify_mentions',
                    'notify_achievements',
                    'notify_badges',
                    'notify_announcements',
                    'notify_server_updates',
                    'notify_moderation',
                    'notify_chat_mentions',
                    'notify_chat_likes',
                    'notify_pm_participants',
                ];
                foreach ($notifyFields as $f) {
                    $updates[$f] = $request->boolean($f);
                }
                $user->fill($updates)->save();

                // Log notifications update
                AuditLogger::logProfile('update', $user->id, [
                    'section' => 'notifications',
                    'changes' => array_keys($updates),
                ], $request);
                break;

            case 'display':
                // Favorite achievement and badge
                $updates['favorite_achievement_id'] = $request->input('favorite_achievement_id') ?: null;
                $updates['favorite_badge_id'] = $request->input('favorite_badge_id') ?: null;
                // Feed content preferences (checkboxes) - absence => false
                $feedPrefs = [
                    'feed_show_posts' => $request->boolean('feed_show_posts'),
                    'feed_show_topics' => $request->boolean('feed_show_topics'),
                    'feed_show_statuses' => $request->boolean('feed_show_statuses'),
                ];
                $user->fill($updates + $feedPrefs)->save();

                // Log display update
                AuditLogger::logProfile('update', $user->id, [
                    'section' => 'display',
                    'changes' => array_keys($updates + $feedPrefs),
                ], $request);
                break;

            default:
                // Fallback to no-op to avoid unintended resets
                break;
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Log account deletion before deleting
        AuditLogger::logProfile('delete', $user->id, [
            'reason' => 'user_requested_deletion',
        ], $request);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

