@extends('admin.layouts.app')

@section('title', $achievement->name . ' - Achievement Details - Admin - ' . config('product.community.name'))
@section('description', 'View details for the ' . $achievement->name . ' achievement.')

@section('content')
    
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center text-sm text-zinc-400 mb-6">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">
                <i class="fas fa-tachometer-alt mr-1"></i>Admin
            </a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="{{ route('admin.achievements.index') }}" class="hover:text-orange-400 transition-colors">Achievements</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-white">{{ $achievement->name }}</span>
        </nav>

        <!-- Header -->
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-lg mr-4" style="background-color: {{ $achievement->color }}20; border: 1px solid {{ $achievement->color }}40;">
                        <i class="{{ $achievement->icon }} text-lg" style="color: {{ $achievement->color }};"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-white">{{ $achievement->name }}</h1>
                        <p class="text-zinc-400 mt-1">{{ $achievement->description }}</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3 mt-4 sm:mt-0">
                    <a href="{{ route('admin.achievements.edit', $achievement) }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-edit mr-2"></i>Edit Achievement
                    </a>
                    <a href="{{ route('admin.achievements.index') }}" class="inline-flex items-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Back to List
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Achievement Details -->
            <div class="lg:col-span-2">
                <div class="bg-zinc-800 rounded-xl p-6 border border-zinc-700">
                    <h2 class="text-xl font-semibold text-white mb-6">Achievement Details</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-zinc-300 mb-2">Name</label>
                            <div class="text-white bg-zinc-900 rounded-lg px-3 py-2 border border-zinc-600">
                                {{ $achievement->name }}
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-zinc-300 mb-2">Points</label>
                            <div class="text-white bg-zinc-900 rounded-lg px-3 py-2 border border-zinc-600">
                                {{ $achievement->points }}
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-zinc-300 mb-2">Type</label>
                            <div class="text-white bg-zinc-900 rounded-lg px-3 py-2 border border-zinc-600">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $achievement->type === 'automatic' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                    <i class="fas fa-{{ $achievement->type === 'automatic' ? 'cog' : 'hand-paper' }} mr-1"></i>
                                    {{ ucfirst($achievement->type) }}
                                </span>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-zinc-300 mb-2">Status</label>
                            <div class="text-white bg-zinc-900 rounded-lg px-3 py-2 border border-zinc-600">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $achievement->is_active ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800' }}">
                                    <i class="fas fa-{{ $achievement->is_active ? 'check' : 'times' }} mr-1"></i>
                                    {{ $achievement->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-zinc-300 mb-2">Description</label>
                            <div class="text-white bg-zinc-900 rounded-lg px-3 py-2 border border-zinc-600">
                                {{ $achievement->description }}
                            </div>
                        </div>
                        
                        @if($achievement->criteria)
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-zinc-300 mb-2">Achievement Criteria</label>
                            
                            <!-- Advanced DB Criteria -->
                            @php
                                $advancedCriteria = $achievement->advancedCriteria()->where('is_active', true)->get();
                            @endphp
                            
                            @if($advancedCriteria->count() > 0)
                                <div class="bg-zinc-900 rounded-lg p-4 border border-zinc-600">
                                    <div class="mb-3 px-3 py-1.5 rounded text-sm inline-flex items-center bg-zinc-800/80">
                                        <i class="fas fa-code-branch text-orange-400 mr-2"></i>
                                        <span class="text-orange-400 font-medium">
                                            {{ strtoupper($achievement->criteria_logic ?? 'all') === 'ALL' || strtoupper($achievement->criteria_logic ?? 'all') === 'AND' ? 'ALL' : 'ANY' }} 
                                            criteria must be met
                                        </span>
                                    </div>
                                    
                                    <div class="space-y-3">
                                        @foreach($advancedCriteria as $index => $criterion)
                                            <div class="bg-zinc-800/60 rounded-lg p-3 border border-zinc-700/80 flex items-start">
                                                <div class="h-6 w-6 rounded-full bg-orange-600/20 border border-orange-600/30 flex-shrink-0 flex items-center justify-center mr-3 mt-0.5">
                                                    <span class="text-xs text-orange-400 font-bold">{{ $index + 1 }}</span>
                                                </div>
                                                <div>
                                                    <div class="text-white text-sm font-medium">
                                                        {{ $criterion->getReadableDescription() }}
                                                    </div>
                                                    <div class="text-zinc-400 text-xs mt-1 flex items-center">
                                                        <span class="px-1.5 py-0.5 bg-zinc-700/50 rounded text-zinc-300">
                                                            {{ ucfirst(str_replace('_', ' ', $criterion->type)) }}
                                                        </span>
                                                        <span class="mx-2">•</span>
                                                        <span>
                                                            {{ ucfirst(str_replace('_', ' ', $criterion->operation)) }}
                                                            {{ $criterion->value }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <!-- JSON-based Criteria -->
                                <div class="text-white bg-zinc-900 rounded-lg px-4 py-3 border border-zinc-600">
                                    @php
                                        $criteria = is_string($achievement->criteria) ? json_decode($achievement->criteria, true) : $achievement->criteria;
                                        $isMultiCriteria = isset($criteria['items']) && is_array($criteria['items']);
                                        $criteriaItems = $isMultiCriteria ? $criteria['items'] : [$criteria];
                                        $criteriaLogic = $isMultiCriteria ? strtoupper($criteria['logic'] ?? 'AND') : 'AND';
                                    @endphp
                                    @if($criteria)
                                        @if($isMultiCriteria)
                                            <div class="mb-3 px-3 py-1.5 rounded text-sm inline-flex items-center bg-zinc-800/80">
                                                <i class="fas fa-code-branch text-orange-400 mr-2"></i>
                                                <span class="text-orange-400 font-medium">
                                                    {{ $criteriaLogic === 'AND' ? 'ALL' : 'ANY' }} criteria must be met
                                                </span>
                                            </div>
                                            <div class="space-y-3">
                                                @foreach($criteriaItems as $index => $item)
                                                    <div class="bg-zinc-800/60 rounded-lg p-3 border border-zinc-700/80 flex items-start">
                                                        <div class="h-6 w-6 rounded-full bg-orange-600/20 border border-orange-600/30 flex-shrink-0 flex items-center justify-center mr-3 mt-0.5">
                                                            <span class="text-xs text-orange-400 font-bold">{{ $index + 1 }}</span>
                                                        </div>
                                                        <div>
                                                            <div class="text-white text-sm">
                                                                <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $item['type'] ?? 'Unknown Type')) }}</span>
                                                                @if(isset($item['operation']) && isset($item['value']))
                                                                    <span class="text-zinc-400 ml-1">
                                                                        {{ str_replace('_', ' ', $item['operation']) }}
                                                                    </span>
                                                                    <span class="ml-1">
                                                                        {{ $item['value'] }}
                                                                    </span>
                                                                @elseif(isset($item['count']))
                                                                    <span class="text-zinc-400 ml-1">at least</span>
                                                                    <span class="ml-1">{{ $item['count'] }}</span>
                                                                @elseif(isset($item['days']))
                                                                    <span class="text-zinc-400 ml-1">at least</span>
                                                                    <span class="ml-1">{{ $item['days'] }} days</span>
                                                                @endif
                                                            </div>
                                                            @if(isset($item['description']))
                                                                <div class="text-zinc-400 text-xs mt-1">
                                                                    {{ $item['description'] }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="bg-zinc-800/60 rounded-lg p-3 border border-zinc-700/80">
                                                <div class="text-sm">
                                                    <span class="text-white font-medium">{{ ucfirst(str_replace('_', ' ', $criteria['type'] ?? 'N/A')) }}</span>
                                                    @if(isset($criteria['count']))
                                                        <span class="text-zinc-400 mx-1">at least</span>
                                                        <span class="text-white">{{ $criteria['count'] }}</span>
                                                    @endif
                                                    @if(isset($criteria['days']))
                                                        <span class="text-zinc-400 mx-1">at least</span>
                                                        <span class="text-white">{{ $criteria['days'] }} days</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        <div class="flex items-center text-zinc-500">
                                            <i class="fas fa-exclamation-circle mr-2"></i>
                                            No criteria set for this achievement
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
                
                <!-- Recent Recipients -->
                @if($recentRecipients->count() > 0)
                <div class="bg-zinc-800 rounded-xl p-6 border border-zinc-700 mt-8">
                    <h2 class="text-xl font-semibold text-white mb-6">Recent Recipients ({{ $achievement->users_count }} total)</h2>
                    
                    <div class="space-y-4">
                        @foreach($recentRecipients as $user)
                        <div class="flex items-center justify-between py-3 border-b border-zinc-700 last:border-b-0">
                            <div class="flex items-center">
                                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full mr-3">
                                <div>
                                    <div class="text-white font-medium">{{ $user->name }}</div>
                                    <div class="text-zinc-400 text-sm">{{ $user->email }}</div>
                                </div>
                            </div>
                            <div class="text-right text-sm text-zinc-400">
                                <div>{{ \Carbon\Carbon::parse($user->pivot->awarded_at)->format('M j, Y') }}</div>
                                <div>{{ \Carbon\Carbon::parse($user->pivot->awarded_at)->format('g:i A') }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    
                    @if($achievement->users_count > 10)
                    <div class="mt-4 pt-4 border-t border-zinc-700 text-center">
                        <span class="text-zinc-400 text-sm">And {{ $achievement->users_count - 10 }} more recipients...</span>
                    </div>
                    @endif
                </div>
                @endif
            </div>
            
            <!-- Achievement Stats -->
            <div class="space-y-8">
                <div class="bg-zinc-800 rounded-xl p-6 border border-zinc-700">
                    <h3 class="text-lg font-semibold text-white mb-4">Statistics</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-300">Total Recipients</span>
                            <span class="text-white font-semibold">{{ $achievement->users_count }}</span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-300">Points Value</span>
                            <span class="text-white font-semibold">{{ $achievement->points }}</span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-300">Created</span>
                            <span class="text-white font-semibold">{{ $achievement->created_at->format('M j, Y') }}</span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-300">Last Updated</span>
                            <span class="text-white font-semibold">{{ $achievement->updated_at->format('M j, Y') }}</span>
                        </div>
                    </div>
                </div>
                
                <!-- Achievement Preview -->
                <div class="bg-zinc-800 rounded-xl p-6 border border-zinc-700">
                    <h3 class="text-lg font-semibold text-white mb-4">Preview</h3>
                    
                    <div class="bg-zinc-900 rounded-lg p-4 border border-zinc-600">
                        <div class="flex items-center">
                            <div class="inline-flex items-center justify-center w-10 h-10 rounded-lg mr-3" style="background-color: {{ $achievement->color }}20; border: 1px solid {{ $achievement->color }}40;">
                                <i class="{{ $achievement->icon }} text-sm" style="color: {{ $achievement->color }};"></i>
                            </div>
                            <div class="flex-1">
                                <div class="text-white font-medium">{{ $achievement->name }}</div>
                                <div class="text-zinc-400 text-sm">{{ $achievement->points }} points</div>
                            </div>
                        </div>
                        <div class="text-zinc-300 text-sm mt-2">{{ $achievement->description }}</div>
                    </div>
                </div>

                <!-- Manual Granting -->
                <div class="bg-zinc-800 rounded-xl p-6 border border-zinc-700">
                    <h3 class="text-lg font-semibold text-white mb-4">
                        <i class="fas fa-user-plus mr-2"></i>Manual Granting
                    </h3>
                    
                    <!-- Award Achievement Form -->
                    <form action="{{ route('admin.achievements.award', $achievement) }}" method="POST" class="mb-6">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="user_search" class="block text-sm font-medium text-zinc-300 mb-2">
                                    Grant to User
                                </label>
                                <div class="relative">
                                    <input type="text" 
                                           id="user_search" 
                                           placeholder="Search by username or email..." 
                                           class="w-full px-4 py-3 bg-zinc-900 border border-zinc-600 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                    <div id="user_results" class="absolute z-10 w-full bg-zinc-900 border border-zinc-600 rounded-lg mt-1 max-h-48 overflow-y-auto hidden"></div>
                                </div>
                                <input type="hidden" id="user_id" name="user_id" required>
                                <p class="text-zinc-500 text-xs mt-1">Type to search for users by username or email address</p>
                            </div>
                            
                            <button type="submit" 
                                    class="w-full inline-flex items-center justify-center px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                    id="award_button"
                                    disabled>
                                <i class="fas fa-trophy mr-2"></i>Award Achievement
                            </button>
                        </div>
                    </form>

                    <!-- Revoke Achievement Form -->
                    <div class="border-t border-zinc-700 pt-6">
                        <form action="{{ route('admin.achievements.revoke', $achievement) }}" method="POST">
                            @csrf
                            <div class="space-y-4">
                                <div>
                                    <label for="revoke_user_search" class="block text-sm font-medium text-zinc-300 mb-2">
                                        Revoke from User
                                    </label>
                                    <div class="relative">
                                        <input type="text" 
                                               id="revoke_user_search" 
                                               placeholder="Search recipients..." 
                                               class="w-full px-4 py-3 bg-zinc-900 border border-zinc-600 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                        <div id="revoke_user_results" class="absolute z-10 w-full bg-zinc-900 border border-zinc-600 rounded-lg mt-1 max-h-48 overflow-y-auto hidden"></div>
                                    </div>
                                    <input type="hidden" id="revoke_user_id" name="user_id" required>
                                    <p class="text-zinc-500 text-xs mt-1">Only users who currently have this achievement will appear</p>
                                </div>
                                
                                <button type="submit" 
                                        class="w-full inline-flex items-center justify-center px-4 py-3 bg-orange-600 hover:bg-orange-700 text-white rounded-lg font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                        id="revoke_button"
                                        disabled>
                                    <i class="fas fa-times mr-2"></i>Revoke Achievement
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const userSearch = document.getElementById('user_search');
    const userResults = document.getElementById('user_results');
    const userIdInput = document.getElementById('user_id');
    const awardButton = document.getElementById('award_button');
    
    const revokeUserSearch = document.getElementById('revoke_user_search');
    const revokeUserResults = document.getElementById('revoke_user_results');
    const revokeUserIdInput = document.getElementById('revoke_user_id');
    const revokeButton = document.getElementById('revoke_button');
    
    let searchTimeout;
    
    // User search for awarding
    userSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            userResults.classList.add('hidden');
            userIdInput.value = '';
            awardButton.disabled = true;
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`/admin/users/search?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    displayUserResults(data, userResults, userIdInput, awardButton, userSearch);
                })
                .catch(error => {
                    console.error('Error:', error);
                    userResults.classList.add('hidden');
                });
        }, 300);
    });
    
    // User search for revoking
    revokeUserSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            revokeUserResults.classList.add('hidden');
            revokeUserIdInput.value = '';
            revokeButton.disabled = true;
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`/admin/achievements/{{ $achievement->id }}/recipients/search?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    displayUserResults(data, revokeUserResults, revokeUserIdInput, revokeButton, revokeUserSearch);
                })
                .catch(error => {
                    console.error('Error:', error);
                    revokeUserResults.classList.add('hidden');
                });
        }, 300);
    });
    
    function displayUserResults(users, resultsContainer, idInput, button, searchInput) {
        if (users.length === 0) {
            resultsContainer.innerHTML = '<div class="px-4 py-3 text-zinc-400 text-sm">No users found</div>';
            resultsContainer.classList.remove('hidden');
            return;
        }
        
        const html = users.map(user => `
            <div class="px-4 py-3 hover:bg-zinc-800 cursor-pointer border-b border-zinc-700 last:border-b-0 user-result" data-user-id="${user.id}" data-user-name="${user.name}">
                <div class="flex items-center">
                    <img src="${user.avatar}" alt="${user.name}" class="w-8 h-8 rounded-full mr-3">
                    <div>
                        <div class="text-white text-sm font-medium">${user.name}</div>
                        <div class="text-zinc-400 text-xs">${user.email}</div>
                    </div>
                </div>
            </div>
        `).join('');
        
        resultsContainer.innerHTML = html;
        resultsContainer.classList.remove('hidden');
        
        // Add click handlers
        resultsContainer.querySelectorAll('.user-result').forEach(item => {
            item.addEventListener('click', function() {
                const userId = this.dataset.userId;
                const userName = this.dataset.userName;
                
                idInput.value = userId;
                searchInput.value = userName;
                resultsContainer.classList.add('hidden');
                button.disabled = false;
            });
        });
    }
    
    // Hide results when clicking outside
    document.addEventListener('click', function(e) {
        if (!userSearch.contains(e.target) && !userResults.contains(e.target)) {
            userResults.classList.add('hidden');
        }
        if (!revokeUserSearch.contains(e.target) && !revokeUserResults.contains(e.target)) {
            revokeUserResults.classList.add('hidden');
        }
    });
});
</script>
@endpush
@endsection