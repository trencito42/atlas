{{-- Admin Navigation - Grouped by Function --}}
<div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4 mb-8">
    <nav class="flex flex-wrap gap-3">
        {{-- Dashboard --}}
        <div class="dropdown">
            <button class="flex items-center gap-1 px-3 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-white">
                <span class="material-icons text-sm">dashboard</span>
                <span>Dashboard</span>
                <span class="material-icons text-sm">expand_more</span>
            </button>
            <div class="dropdown-content hidden absolute mt-1 bg-zinc-800 border border-zinc-700 rounded shadow-lg z-10">
                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Overview</a>
                <a href="{{ route('admin.settings') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">System Settings</a>
                <a href="{{ route('admin.logs') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">System Logs</a>
            </div>
        </div>

        {{-- Community Management --}}
        <div class="dropdown">
            <button class="flex items-center gap-1 px-3 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-white">
                <span class="material-icons text-sm">groups</span>
                <span>Community</span>
                <span class="material-icons text-sm">expand_more</span>
            </button>
            <div class="dropdown-content hidden absolute mt-1 bg-zinc-800 border border-zinc-700 rounded shadow-lg z-10">
                <a href="{{ route('admin.users.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Users</a>
                <a href="{{ route('admin.groups.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Groups</a>
                <a href="{{ route('admin.levels.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Levels & XP</a>
                <a href="{{ route('admin.achievements.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Achievements</a>
            </div>
        </div>

        {{-- Forum Management --}}
        <div class="dropdown">
            <button class="flex items-center gap-1 px-3 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-white">
                <span class="material-icons text-sm">forum</span>
                <span>Forums</span>
                <span class="material-icons text-sm">expand_more</span>
            </button>
            <div class="dropdown-content hidden absolute mt-1 bg-zinc-800 border border-zinc-700 rounded shadow-lg z-10">
                <a href="{{ route('admin.forums.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Forum Categories</a>
                <a href="{{ route('admin.topics.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Topics</a>
                <a href="{{ route('admin.posts.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Posts</a>
            </div>
        </div>

        {{-- Server Management --}}
        <div class="dropdown">
            <button class="flex items-center gap-1 px-3 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-white">
                <span class="material-icons text-sm">dns</span>
                <span>Servers</span>
                <span class="material-icons text-sm">expand_more</span>
            </button>
            <div class="dropdown-content hidden absolute mt-1 bg-zinc-800 border border-zinc-700 rounded shadow-lg z-10">
                <a href="{{ route('admin.servers.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Game Servers</a>
                <a href="{{ route('admin.servers.status') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Server Status</a>
                <a href="{{ route('admin.chat.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Chat Logs</a>
            </div>
        </div>

        {{-- Appearance --}}
        <div class="dropdown">
            <button class="flex items-center gap-1 px-3 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-white">
                <span class="material-icons text-sm">palette</span>
                <span>Appearance</span>
                <span class="material-icons text-sm">expand_more</span>
            </button>
            <div class="dropdown-content hidden absolute mt-1 bg-zinc-800 border border-zinc-700 rounded shadow-lg z-10">
                <a href="{{ route('admin.badges.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Badges</a>
                <a href="{{ route('admin.cosmetics.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Cosmetic Items</a>
                <a href="{{ route('admin.sidebar.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Sidebar Widgets</a>
            </div>
        </div>

        {{-- System Notifications --}}
        <div class="dropdown">
            <button class="flex items-center gap-1 px-3 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-white">
                <span class="material-icons text-sm">notifications</span>
                <span>Notifications</span>
                <span class="material-icons text-sm">expand_more</span>
            </button>
            <div class="dropdown-content hidden absolute mt-1 bg-zinc-800 border border-zinc-700 rounded shadow-lg z-10">
                <a href="{{ route('admin.notifications.send') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">Send Notification</a>
                <a href="{{ route('admin.notifications.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700">View All</a>
            </div>
        </div>
    </nav>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Setup dropdown toggles
    const dropdowns = document.querySelectorAll('.dropdown');
    
    dropdowns.forEach(dropdown => {
        const button = dropdown.querySelector('button');
        const content = dropdown.querySelector('.dropdown-content');
        
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            
            // Close all other dropdowns
            dropdowns.forEach(d => {
                if (d !== dropdown) {
                    d.querySelector('.dropdown-content').classList.add('hidden');
                }
            });
            
            // Toggle current dropdown
            content.classList.toggle('hidden');
        });
    });
    
    // Close dropdowns when clicking elsewhere
    document.addEventListener('click', function() {
        dropdowns.forEach(dropdown => {
            dropdown.querySelector('.dropdown-content').classList.add('hidden');
        });
    });
});
</script>

<style>
.dropdown {
    position: relative;
    display: inline-block;
}
</style>
