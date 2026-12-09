@extends('admin.layouts.app')

@section('title', 'Achievements Management - Admin Panel - ' . config('product.community.name'))
@section('description', 'Manage achievements for ' . config('product.community.name') . ' users.')

@section('content')
    
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white mb-2">Achievements Management</h1>
                    <p class="text-zinc-400">Create and manage user achievements</p>
                </div>
                <div class="mt-4 sm:mt-0">
                    <a href="{{ route('admin.achievements.create') }}" 
                       class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Create Achievement
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg text-sm">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg text-sm">
                 <i class="fas fa-exclamation-triangle mr-2 text-orange-400"></i><span class="text-orange-400">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Achievements List -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-800">
                <h2 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-trophy mr-3 text-yellow-500"></i>
                    Achievements ({{ $achievements->total() }})
                </h2>
            </div>

            @if($achievements->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-zinc-800/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Achievement</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Points</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Recipients</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-800">
                            @foreach($achievements as $achievement)
                                <tr class="hover:bg-zinc-800/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-lg flex items-center justify-center text-lg" 
                                                 style="background-color: {{ $achievement->color }}20; color: {{ $achievement->color }}">
                                                @if($achievement->icon)
                                                    <i class="{{ $achievement->icon }}"></i>
                                                @else
                                                    <i class="fas fa-trophy"></i>
                                                @endif
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-white">{{ $achievement->name }}</div>
                                                <div class="text-xs text-zinc-400 max-w-xs truncate">{{ $achievement->description }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            {{ $achievement->type === 'automatic' ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400' }}">
                                            {{ ucfirst($achievement->type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-sm font-medium text-yellow-400">{{ $achievement->points }} pts</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-sm text-zinc-300">{{ $achievement->users_count }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            {{ $achievement->is_active ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' }}">
                                            {{ $achievement->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('admin.achievements.show', $achievement) }}" 
                                               class="text-blue-400 hover:text-blue-300 transition-colors" 
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('admin.achievements.edit', $achievement) }}" 
                                               class="text-yellow-400 hover:text-yellow-300 transition-colors" 
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.achievements.destroy', $achievement) }}" 
                                                  class="inline" onsubmit="return confirm('Are you sure you want to delete this achievement?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="text-orange-400 hover:text-orange-300 transition-colors" 
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($achievements->hasPages())
                    <div class="px-6 py-4 border-t border-zinc-800">
                        {{ $achievements->links() }}
                    </div>
                @endif
            @else
                <div class="p-8 text-center">
                    <div class="w-16 h-16 bg-zinc-800 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-trophy text-zinc-600 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">No Achievements Found</h3>
                    <p class="text-zinc-400 mb-6">Get started by creating your first achievement for the community.</p>
                    <a href="{{ route('admin.achievements.create') }}" 
                       class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Create First Achievement
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection