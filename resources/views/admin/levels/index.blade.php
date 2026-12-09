@extends('admin.layouts.app')

@section('title', 'Level Management - Admin Panel - ' . config('product.community.name'))
@section('description', 'Manage user levels and progression system in the ' . config('product.community.name') . ' admin panel.')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 lg:mb-8">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                    <span class="material-icons text-purple-400 mr-3">trending_up</span>
                    Level Management
                </h1>
                <p class="text-zinc-400 text-sm lg:text-base">Configure user progression levels based on XP activity</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('admin.levels.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <span class="material-icons mr-2">add</span> Create Level
                </a>
                <a href="{{ route('admin.dashboard') }}"
                   class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <span class="material-icons mr-2">arrow_back</span> Back to Dashboard
                </a>
            </div>
        </div>

        @if(session('status'))
            <div class="mb-6 bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg">
                <span class="material-icons mr-2">check_circle</span>{{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg">
                <div class="flex items-center mb-2">
                    <span class="material-icons mr-2 text-red-400">error</span>
                    <span class="font-medium text-red-400">Please fix the following errors:</span>
                </div>
                <ul class="list-disc list-inside text-sm space-y-1 text-red-400">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Levels List -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="px-4 sm:px-6 py-3 bg-zinc-800/50 border-b border-zinc-800">
                <h3 class="text-sm font-semibold text-white">User Levels</h3>
                <p class="text-xs text-zinc-400 mt-1">Configure level requirements and appearance</p>
            </div>

            <div class="divide-y divide-zinc-800">
                @forelse($levels as $level)
                    <div class="px-4 sm:px-6 py-4 hover:bg-zinc-800/30 transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <!-- Level Icon/Color -->
                                <div class="w-12 h-12 rounded-lg flex items-center justify-center" style="background-color: {{ $level->color }}20; border: 2px solid {{ $level->color }};">
                                    <span class="material-icons text-white text-lg">{{ $level->icon ?? 'grade' }}</span>
                                </div>

                                <!-- Level Info -->
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h4 class="text-lg font-semibold text-white">{{ $level->name }}</h4>
                                        @if($level->is_default)
                                            <span class="px-2 py-0.5 bg-blue-500/20 text-blue-400 text-xs rounded-full">Default</span>
                                        @endif
                                    </div>
                                    <div class="text-sm text-zinc-400 mt-1">
                                        {{ $level->min_xp }} - {{ $level->max_xp ?? '∞' }} XP
                                        <span class="mx-2">•</span>
                                        <span style="color: {{ $level->color }};">{{ $level->color }}</span>
                                        <span class="mx-2">•</span>
                                        Order: {{ $level->sort_order }}
                                    </div>
                                    <div class="text-xs text-zinc-500 mt-1">
                                        {{ $level->users()->count() }} users assigned
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('admin.levels.edit', $level) }}"
                                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded transition-colors">
                                    <span class="material-icons text-sm mr-1">edit</span>Edit
                                </a>
                                @if(!$level->is_default)
                                    <form method="POST" action="{{ route('admin.levels.destroy', $level) }}"
                                          onsubmit="return confirm('Are you sure you want to delete this level?')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white text-sm rounded transition-colors">
                                            <span class="material-icons text-sm mr-1">delete</span>Delete
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-4 sm:px-6 py-8 text-center">
                        <span class="material-icons text-zinc-600 text-4xl mb-2">trending_up</span>
                        <p class="text-zinc-400">No levels configured yet.</p>
                        <a href="{{ route('admin.levels.create') }}" class="text-purple-400 hover:text-purple-300 mt-2 inline-block">
                            Create your first level →
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- XP Configuration -->
        <div class="mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                <span class="material-icons text-orange-400 mr-2">settings</span>
                XP Calculation Settings
            </h3>
            <p class="text-zinc-400 text-sm mb-6">Configure how much XP users earn for different activities</p>

            <form method="POST" action="{{ route('admin.xp.settings.update') }}" class="space-y-6">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Post</label>
                        <input type="number" name="xp_per_post" value="{{ old('xp_per_post', config('xp.per_post', 5)) }}" min="0" max="100"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded for each forum post</p>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Status Update</label>
                        <input type="number" name="xp_per_status_update" value="{{ old('xp_per_status_update', config('xp.per_status_update', 3)) }}" min="0" max="50"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded for each status update</p>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Like Received</label>
                        <input type="number" name="xp_per_like_received" value="{{ old('xp_per_like_received', config('xp.per_like_received', 2)) }}" min="0" max="50"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded for each like on user's posts</p>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Like Given</label>
                        <input type="number" name="xp_per_like_given" value="{{ old('xp_per_like_given', config('xp.per_like_given', 1)) }}" min="0" max="25"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded for each like given to others</p>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Status Like Received</label>
                        <input type="number" name="xp_per_status_like_received" value="{{ old('xp_per_status_like_received', config('xp.per_status_like_received', 2)) }}" min="0" max="50"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded for each like on status updates</p>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Status Like Given</label>
                        <input type="number" name="xp_per_status_like_given" value="{{ old('xp_per_status_like_given', config('xp.per_status_like_given', 1)) }}" min="0" max="25"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded for each status like given</p>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-2">XP per Daily Login</label>
                        <input type="number" name="xp_per_daily_login" value="{{ old('xp_per_daily_login', config('xp.per_daily_login', 10)) }}" min="0" max="50"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        <p class="text-xs text-zinc-500 mt-1">XP awarded per day in login streak (max 10 days)</p>
                    </div>
                </div>
                <div class="flex justify-end pt-4">
                    <button type="submit" class="px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors">
                        <span class="material-icons mr-2">save</span>Save XP Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Level System Info -->
        <div class="mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                <span class="material-icons text-blue-400 mr-2">info</span>
                Level System Information
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-green-400 mr-2">check_circle</span>
                        <span class="font-medium text-white">Automatic Assignment</span>
                    </div>
                    <p class="text-zinc-400">Users are automatically assigned levels based on their post count. Levels update when users make new posts.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-purple-400 mr-2">palette</span>
                        <span class="font-medium text-white">Visual Integration</span>
                    </div>
                    <p class="text-zinc-400">Levels are displayed in forum posts, user profiles, and throughout the community interface.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-blue-400 mr-2">settings</span>
                        <span class="font-medium text-white">Flexible Configuration</span>
                    </div>
                    <p class="text-zinc-400">Configure post requirements, colors, icons, and display order for each level.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-orange-400 mr-2">security</span>
                        <span class="font-medium text-white">Safe Deletion</span>
                    </div>
                    <p class="text-zinc-400">Levels with assigned users cannot be deleted. Reassign users before removing levels.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection