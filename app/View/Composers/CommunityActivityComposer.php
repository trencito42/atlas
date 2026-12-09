<?php

namespace App\View\Composers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Data for the "who's online" strip in the public footer.
 *
 * Previously five queries ran inside the layout on every page view; the result is
 * now computed once a minute and shared by all visitors.
 */
class CommunityActivityComposer
{
    public const CACHE_KEY = 'community.activity.v1';

    public function compose(View $view): void
    {
        $view->with('activity', Cache::remember(self::CACHE_KEY, 60, function () {
            $online = User::query()->where('last_seen', '>=', now()->subMinutes(5));
            $today = User::query()->where('last_seen', '>=', now()->subDay());

            return [
                'online' => (clone $online)->orderByDesc('last_seen')->take(15)->get(),
                'recent' => (clone $today)->where('last_seen', '<', now()->subMinutes(5))->orderByDesc('last_seen')->take(10)->get(),
                'online_count' => $online->count(),
                'today_count' => $today->count(),
                'total_count' => User::query()->count(),
            ];
        }));
    }
}
