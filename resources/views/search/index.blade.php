@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h1 class="text-3xl font-bold text-white mb-6 flex items-center gap-2">
            <span class="material-icons text-orange-400">search</span>
            Global Search
        </h1>
        
        <div class="bg-zinc-900 border border-zinc-700 rounded-xl p-6 mb-8">
            <div class="mb-6">
                <label for="search-input" class="sr-only">Search Query</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="material-icons text-zinc-400">search</span>
                    </div>
                    <input id="search-input" type="text" 
                           class="bg-zinc-800 border border-zinc-700 text-white rounded-xl py-3 pl-10 pr-4 block w-full focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                           placeholder="Search for users, topics, posts, servers..." 
                           value="{{ request()->query('q') }}">
                </div>
            </div>
            
            <div class="flex flex-wrap gap-4">
                <button type="button" id="search-filter-all" 
                        class="px-4 py-2 rounded-xl bg-orange-500 text-white text-sm font-medium">
                    All Results
                </button>
                <button type="button" id="search-filter-users" 
                        class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm font-medium">
                    Users
                </button>
                <button type="button" id="search-filter-topics" 
                        class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm font-medium">
                    Topics
                </button>
                <button type="button" id="search-filter-posts" 
                        class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm font-medium">
                    Posts
                </button>
                <button type="button" id="search-filter-statuses" 
                        class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm font-medium">
                    Status Updates
                </button>
                <button type="button" id="search-filter-servers" 
                        class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm font-medium">
                    Servers
                </button>
            </div>
        </div>
        
        <!-- Loading indicator -->
        <div id="search-loading" class="hidden">
            <div class="flex justify-center items-center py-12">
                <div class="animate-spin rounded-full h-12 w-12 border-t-2 border-b-2 border-orange-500"></div>
            </div>
        </div>
        
        <!-- Results sections -->
        <div id="search-results">
            <div class="text-center text-zinc-400 py-12">
                <p class="text-xl font-light">Enter a search term above to find users, topics, posts, and more.</p>
            </div>
        </div>
        
        <!-- Empty state -->
        <div id="search-empty" class="hidden">
            <div class="text-center text-zinc-400 py-12">
                <span class="material-icons text-5xl mb-2">search_off</span>
                <p class="text-xl font-light">No results found for your search.</p>
                <p class="text-zinc-500 mt-2">Try a different search term or filter.</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');
    const searchLoading = document.getElementById('search-loading');
    const searchEmpty = document.getElementById('search-empty');
    const filterButtons = document.querySelectorAll('[id^="search-filter-"]');
    
    let currentType = 'all';
    let currentQuery = '{{ request()->query('q') }}';
    let searchTimeout;
    
    // Initial search if query is present
    if (currentQuery) {
        performSearch(currentQuery, currentType);
    }
    
    // Search input handler
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        currentQuery = this.value.trim();
        
        if (currentQuery.length < 2) {
            searchResults.innerHTML = `
                <div class="text-center text-zinc-400 py-12">
                    <p class="text-xl font-light">Enter a search term above to find users, topics, posts, and more.</p>
                </div>
            `;
            searchEmpty.classList.add('hidden');
            return;
        }
        
        searchTimeout = setTimeout(() => {
            performSearch(currentQuery, currentType);
            
            // Update URL without reloading
            const url = new URL(window.location);
            url.searchParams.set('q', currentQuery);
            window.history.pushState({}, '', url);
        }, 500);
    });
    
    // Filter buttons
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const type = this.id.replace('search-filter-', '');
            
            // Update active button
            filterButtons.forEach(btn => {
                btn.classList.remove('bg-orange-500', 'text-white');
                btn.classList.add('bg-zinc-800', 'text-zinc-300');
            });
            this.classList.remove('bg-zinc-800', 'text-zinc-300');
            this.classList.add('bg-orange-500', 'text-white');
            
            currentType = type;
            
            if (currentQuery && currentQuery.length >= 2) {
                performSearch(currentQuery, currentType);
            }
        });
    });
    
    function performSearch(query, type) {
        // Show loading
        searchResults.innerHTML = '';
        searchLoading.classList.remove('hidden');
        searchEmpty.classList.add('hidden');
        
        fetch(`/api/search?q=${encodeURIComponent(query)}&type=${type}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Search failed');
                }
                return response.json();
            })
            .then(data => {
                searchLoading.classList.add('hidden');
                
                if (data.count === 0) {
                    searchEmpty.classList.remove('hidden');
                    return;
                }
                
                renderSearchResults(data.results);
            })
            .catch(error => {
                console.error('Error performing search:', error);
                searchLoading.classList.add('hidden');
                searchResults.innerHTML = `
                    <div class="text-center text-red-400 py-12">
                        <p class="text-xl font-light">An error occurred while searching. Please try again.</p>
                    </div>
                `;
            });
    }
    
    function renderSearchResults(results) {
        searchResults.innerHTML = '';
        
        // Render each result section
        const sections = {
            users: { title: 'Users', icon: 'person' },
            topics: { title: 'Topics', icon: 'forum' },
            posts: { title: 'Posts', icon: 'chat' },
            statuses: { title: 'Status Updates', icon: 'update' },
            servers: { title: 'Servers', icon: 'dns' }
        };
        
        for (const [key, items] of Object.entries(results)) {
            if (!items || items.length === 0) continue;
            
            const section = document.createElement('div');
            section.className = 'mb-8';
            
            const header = document.createElement('div');
            header.className = 'flex items-center gap-2 mb-4';
            header.innerHTML = `
                <span class="material-icons text-orange-400">${esc(sections[key].icon)}</span>
                <h2 class="text-xl font-bold text-white">${esc(sections[key].title)}</h2>
                <span class="text-zinc-500 text-sm">(${items.length})</span>
            `;
            section.appendChild(header);
            
            const resultsList = document.createElement('div');
            resultsList.className = 'space-y-3';
            
            // Render items based on type
            items.forEach(item => {
                const resultItem = document.createElement('div');
                resultItem.className = 'bg-zinc-800 border border-zinc-700 rounded-xl p-4 hover:bg-zinc-700 transition';
                
                if (key === 'users') {
                    resultItem.innerHTML = `
                        <a href="${esc(item.url)}" class="flex items-center gap-3">
                            <img src="${esc(item.avatar || '/images/default-avatar.jpg')}" alt="${esc(item.name)}" class="w-10 h-10 rounded">
                            <div>
                                <div class="font-medium text-white">${esc(item.name)}</div>
                            </div>
                        </a>
                    `;
                } else if (key === 'topics') {
                    resultItem.innerHTML = `
                        <a href="${esc(item.url)}" class="block">
                            <div class="font-medium text-white mb-1 break-all">${esc(item.title)}</div>
                            <div class="text-sm text-zinc-400">
                                <span>Posted by <a href="/profile/${esc(item.author)}" class="text-orange-400 hover:underline">${esc(item.author)}</a></span>
                                <span>&bull;</span>
                                <span>${esc(item.date)}</span>
                            </div>
                        </a>
                    `;
                } else if (key === 'posts' || key === 'statuses') {
                    resultItem.innerHTML = `
                        <a href="${esc(item.url)}" class="block">
                            <div class="text-white mb-1 break-all">${esc(item.content)}</div>
                            <div class="text-sm text-zinc-400">
                                <span>Posted by <a href="/profile/${esc(item.author)}" class="text-orange-400 hover:underline">${esc(item.author)}</a></span>
                                <span>&bull;</span>
                                <span>${esc(item.date)}</span>
                            </div>
                        </a>
                    `;
                } else if (key === 'servers') {
                    resultItem.innerHTML = `
                        <a href="${esc(item.url)}" class="block">
                            <div class="font-medium text-white mb-1">${esc(item.name)}</div>
                            <div class="text-sm text-zinc-400 mb-1">${esc(item.description || '')}</div>
                            <div class="flex items-center gap-2 text-xs text-zinc-500">
                                <span class="bg-zinc-700 px-2 py-1 rounded">${esc(item.game || 'Unknown')}</span>
                                <span>${esc(item.address)}</span>
                            </div>
                        </a>
                    `;
                }
                
                resultsList.appendChild(resultItem);
            });
            
            section.appendChild(resultsList);
            searchResults.appendChild(section);
        }
    }
});
</script>
@endpush

@endsection