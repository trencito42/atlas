{{-- Who's online. Data comes from CommunityActivityComposer (cached for a minute). --}}
<section class="relative border-t border-zinc-800 bg-surface/70" aria-labelledby="activity-heading">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <h2 id="activity-heading" class="sr-only">Community activity</h2>
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex-1">
                <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wider text-ink">
                    <span class="h-2.5 w-2.5 rounded-full bg-accent motion-safe:animate-pulse" aria-hidden="true"></span>
                    Online now
                </h3>
                <ul class="flex flex-wrap items-center gap-1.5 text-xs">
                    @forelse ($activity['online'] as $member)
                        <li class="flex items-center gap-1.5 rounded-full border border-zinc-800 bg-surface px-2 py-0.5">
                            <img src="{{ $member->avatar_url }}" alt="" class="h-5 w-5 rounded-full" loading="lazy" width="20" height="20">
                            <x-user-link :user="$member" class="max-w-[120px] truncate font-medium hover:underline" />
                        </li>
                    @empty
                        <li class="text-muted">No members online right now.</li>
                    @endforelse
                    @if ($activity['online_count'] > $activity['online']->count())
                        <li class="text-muted">and {{ $activity['online_count'] - $activity['online']->count() }} more</li>
                    @endif
                </ul>            </div>

            <div class="flex-1">
                <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wider text-ink">
                    <span class="material-icons text-muted" aria-hidden="true">schedule</span>
                    Active in the last 24 hours
                </h3>
                <ul class="flex flex-wrap items-center gap-1.5 text-xs">
                    @forelse ($activity['recent'] as $member)
                        <li class="flex items-center gap-1.5 rounded-full border border-zinc-800 bg-surface/60 px-2 py-0.5">
                            <img src="{{ $member->avatar_url }}" alt="" class="h-5 w-5 rounded-full opacity-80" loading="lazy" width="20" height="20">
                            <x-user-link :user="$member" class="max-w-[120px] truncate font-medium hover:underline" />
                        </li>
                    @empty
                        <li class="text-muted">No other recent activity.</li>
                    @endforelse
                </ul>            </div>

            <dl class="flex gap-6">
                <div><dt class="text-[11px] text-muted">Online</dt><dd class="text-xl font-bold text-accent-strong">{{ number_format($activity['online_count']) }}</dd></div>
                <div><dt class="text-[11px] text-muted">Today</dt><dd class="text-xl font-bold text-ink">{{ number_format($activity['today_count']) }}</dd></div>
                <div><dt class="text-[11px] text-muted">Members</dt><dd class="text-xl font-bold text-ink">{{ number_format($activity['total_count']) }}</dd></div>
            </dl>
        </div>

        <div class="mt-8">
            <x-group-legend />
        </div>
    </div>
</section>
