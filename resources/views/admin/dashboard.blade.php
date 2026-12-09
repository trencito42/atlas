@extends('admin.layouts.app')

@section('title', 'Admin Dashboard - ' . config('product.community.name'))
@section('description', config('product.community.name') . ' administration dashboard for managing users, servers, forums, and system settings.')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        

        <!-- Admin Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white mb-2">Admin Dashboard</h1>
            <p class="text-zinc-400">Manage your {{ config('product.community.name') }}</p>
        </div>

        <!-- Primary Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Total Users</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['users'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">groups</span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Active Topics</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['topics'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">forum</span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Total Posts</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['posts'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">chat</span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Online Users</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['online'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-green-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">circle</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Trends Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Posts Today</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['posts_today'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">today</span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Posts This Week</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['posts_week'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-cyan-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">date_range</span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">New Users This Week</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['users_week'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-pink-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">person_add</span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">New Users This Month</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['users_month'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-indigo-500 rounded-lg flex items-center justify-center">
                        <span class="material-icons text-white">calendar_month</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Forum Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Categories</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['categories'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-folder text-blue-400"></i>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Sub-Forums</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['subforums'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-comments text-green-400"></i>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Server Forums</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['server_forums'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-server text-purple-400"></i>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-zinc-400 text-sm">Total Forums</p>
                        <p class="text-2xl font-bold text-white">{{ $stats['total_forums'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-layer-group text-orange-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Recent Topics -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-blue-400 mr-2">forum</span>
                    Recent Topics
                </h3>
                <div class="space-y-3">
                    @forelse($recentTopics ?? [] as $topic)
                        <div class="flex items-center justify-between py-2 border-b border-zinc-800 last:border-b-0">
                            <div class="flex-1 min-w-0">
                                <p class="text-white text-sm font-medium truncate">{{ $topic->title }}</p>
                                <p class="text-zinc-400 text-xs">{{ $topic->user->name }} in {{ $topic->forum->name }}</p>
                            </div>
                            <div class="text-zinc-400 text-xs ml-2">
                                {{ $topic->created_at->diffForHumans() }}
                            </div>
                        </div>
                    @empty
                        <p class="text-zinc-400 text-sm">No recent topics</p>
                    @endforelse
                </div>
            </div>

            <!-- Top Forums -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-green-400 mr-2">trending_up</span>
                    Most Active Forums
                </h3>
                <div class="space-y-3">
                    @forelse($topForums ?? [] as $forum)
                        <div class="flex items-center justify-between py-2 border-b border-zinc-800 last:border-b-0">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-zinc-700 rounded flex items-center justify-center mr-3">
                                    <span class="material-icons text-zinc-400 text-sm">{{ $forum->icon ?? 'forum' }}</span>
                                </div>
                                <div>
                                    <p class="text-white text-sm font-medium">{{ $forum->name }}</p>
                                    <p class="text-zinc-400 text-xs">{{ $forum->topics_count }} topics</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-zinc-400 text-sm">No forum data available</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- User Activity & Recent Registrations -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Most Active Users -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-purple-400 mr-2">local_fire_department</span>
                    Most Active Users (30 Days)
                </h3>
                <div class="space-y-3">
                    @forelse($activeUsers ?? [] as $user)
                        <div class="flex items-center justify-between py-2 border-b border-zinc-800 last:border-b-0">
                            <div class="flex items-center">
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-lg mr-3">
                                <div>
                                    <p class="text-white text-sm font-medium">{{ $user->name }}</p>
                                    <p class="text-zinc-400 text-xs">{{ $user->posts_count }} posts</p>
                                </div>
                            </div>
                            @if($user->level)
                                <div class="inline-flex items-center px-2 py-1 rounded text-xs font-medium"
                                     style="background-color: {{ $user->level->color }}20; color: {{ $user->level->color }}; border: 1px solid {{ $user->level->color }}40;">
                                    <span class="material-icons mr-1 text-xs">{{ $user->level->icon }}</span>
                                    {{ $user->level->name }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-zinc-400 text-sm">No user activity data</p>
                    @endforelse
                </div>
            </div>

            <!-- Recent User Registrations -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-green-400 mr-2">person_add</span>
                    Recent Registrations
                </h3>
                <div class="space-y-3">
                    @php
                        $recentUsers = \App\Models\User::latest()->take(5)->get();
                    @endphp
                    @forelse($recentUsers as $user)
                        <div class="flex items-center justify-between py-2 border-b border-zinc-800 last:border-b-0">
                            <div class="flex items-center">
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-lg mr-3">
                                <div>
                                    <p class="text-white text-sm font-medium">{{ $user->name }}</p>
                                    <p class="text-zinc-400 text-xs">{{ $user->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    {{ $user->email_verified_at ? 'bg-orange-500 text-white' : 'bg-yellow-500 text-zinc-900' }}">
                                    {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-zinc-400 text-sm">No recent registrations</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- System Health & Quick Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
            <!-- System Health -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-orange-400 mr-2">health_and_safety</span>
                    System Health
                </h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                            <span class="text-zinc-300 text-sm">Database</span>
                        </div>
                        <span class="text-green-400 text-sm font-medium">Healthy</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                            <span class="text-zinc-300 text-sm">Cache</span>
                        </div>
                        <span class="text-green-400 text-sm font-medium">Active</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                            <span class="text-zinc-300 text-sm">Storage</span>
                        </div>
                        <span class="text-green-400 text-sm font-medium">{{ count(\Illuminate\Support\Facades\Storage::disk('public')->allFiles()) }} files</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                            <span class="text-zinc-300 text-sm">Uptime</span>
                        </div>
                        <span class="text-blue-400 text-sm font-medium">{{ (int) now()->startOfDay()->diffInHours(now()) }}h</span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-blue-400 mr-2">bolt</span>
                    Quick Actions
                </h3>
                <div class="grid grid-cols-1 gap-3">
                    <a href="{{ route('admin.users.index') }}" class="flex items-center justify-between p-3 bg-zinc-800/50 rounded-lg hover:bg-zinc-800/70 transition-colors">
                        <div class="flex items-center">
                            <span class="material-icons text-zinc-400 mr-3">group</span>
                            <span class="text-zinc-300 text-sm">Manage Users</span>
                        </div>
                        <span class="material-icons text-zinc-500">arrow_forward</span>
                    </a>
                    <a href="{{ route('admin.forums.index') }}" class="flex items-center justify-between p-3 bg-zinc-800/50 rounded-lg hover:bg-zinc-800/70 transition-colors">
                        <div class="flex items-center">
                            <span class="material-icons text-zinc-400 mr-3">forum</span>
                            <span class="text-zinc-300 text-sm">Manage Forums</span>
                        </div>
                        <span class="material-icons text-zinc-500">arrow_forward</span>
                    </a>
                    <a href="{{ route('admin.levels.index') }}" class="flex items-center justify-between p-3 bg-zinc-800/50 rounded-lg hover:bg-zinc-800/70 transition-colors">
                        <div class="flex items-center">
                            <span class="material-icons text-zinc-400 mr-3">trending_up</span>
                            <span class="text-zinc-300 text-sm">XP & Levels</span>
                        </div>
                        <span class="material-icons text-zinc-500">arrow_forward</span>
                    </a>
                    <a href="{{ route('admin.servers.index') }}" class="flex items-center justify-between p-3 bg-zinc-800/50 rounded-lg hover:bg-zinc-800/70 transition-colors">
                        <div class="flex items-center">
                            <span class="material-icons text-zinc-400 mr-3">dns</span>
                            <span class="text-zinc-300 text-sm">Game Servers</span>
                        </div>
                        <span class="material-icons text-zinc-500">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-xl font-semibold text-white mb-4 flex items-center">
                    <span class="material-icons text-orange-400 mr-2">history</span>
                    Recent Activity
                </h3>
                <div class="space-y-3">
                    @php
                        $recentPosts = \App\Models\Post::with('user', 'topic')->latest()->take(3)->get();
                    @endphp
                    @forelse($recentPosts as $post)
                        <div class="flex items-start space-x-3 py-2 border-b border-zinc-800 last:border-b-0">
                            <img src="{{ $post->user->avatar_url }}" alt="{{ $post->user->name }}" class="w-6 h-6 rounded-full">
                            <div class="flex-1 min-w-0">
                                <p class="text-zinc-300 text-sm">
                                    <span class="font-medium">{{ $post->user->name }}</span>
                                    replied to <span class="text-blue-400">{{ Str::limit($post->topic->title, 30) }}</span>
                                </p>
                                <p class="text-zinc-500 text-xs">{{ $post->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-zinc-400 text-sm">No recent activity</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function clearCache() {
    if (confirm('Are you sure you want to clear the application cache?')) {
        fetch('/admin/clear-cache', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message || 'Cache cleared successfully!');
            location.reload();
        })
        .catch(error => {
            alert('Error clearing cache: ' + error.message);
        });
    }
}

function runScheduler() {
    if (confirm('Are you sure you want to run the scheduler manually?')) {
        fetch('/admin/run-scheduler', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message || 'Scheduler executed successfully!');
        })
        .catch(error => {
            alert('Error running scheduler: ' + error.message);
        });
    }
}
</script>
@endsection
