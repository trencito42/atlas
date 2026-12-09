@extends('admin.layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        
        @if(session('status') || session('success'))
            <div class="mb-6 p-4 bg-orange-500/15 border border-orange-500/30 text-orange-300 rounded-xl">
                <i class="fas fa-check-circle mr-2"></i>{{ session('status') ?? session('success') }}
            </div>
        @endif
        
        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-500/15 border border-rose-500/30 text-rose-300 rounded-xl">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            </div>
        @endif

        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-white">Manage Users</h1>
                <p class="text-zinc-400 mt-1">User management and administration</p>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 mb-6" x-data="{ advancedFilters: false }">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <input type="text" id="userSearch" placeholder="Search users by name or email..."
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg pl-10 pr-4 py-2.5 focus:border-orange-400 focus:outline-none">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-zinc-500"></i>
                        </div>
                    </div>
                </div>

                <div class="flex gap-4">
                    <button @click="advancedFilters = !advancedFilters" 
                            class="flex items-center gap-2 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 text-white rounded-lg px-4 py-2.5 transition-colors">
                        <i class="fas fa-filter"></i>
                        <span class="hidden sm:inline">Filters</span>
                        <i :class="advancedFilters ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="text-xs"></i>
                    </button>

                    <button id="refreshUsers" 
                            class="flex items-center gap-2 bg-orange-600/20 hover:bg-orange-600/40 border border-orange-600/30 text-orange-400 rounded-lg px-4 py-2.5 transition-colors">
                        <i class="fas fa-sync-alt"></i>
                        <span class="hidden sm:inline">Refresh</span>
                    </button>
                </div>
            </div>

            <!-- Advanced Filters -->
            <div x-show="advancedFilters" x-transition class="mt-6 pt-4 border-t border-zinc-800 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-2">Role</label>
                    <select id="roleFilter" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-2.5 focus:border-orange-400 focus:outline-none">
                        <option value="">All Roles</option>
                        <option value="Admin">Admin</option>
                        <option value="Moderator">Moderator</option>
                        <option value="Member">Member</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-2">Email Status</label>
                    <select id="emailFilter" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-2.5 focus:border-orange-400 focus:outline-none">
                        <option value="">All Status</option>
                        <option value="verified">Verified</option>
                        <option value="unverified">Unverified</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-2">Account Status</label>
                    <select id="banFilter" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-2.5 focus:border-orange-400 focus:outline-none">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="banned">Banned</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-2">Sort By</label>
                    <select id="sortField" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-2.5 focus:border-orange-400 focus:outline-none">
                        <option value="created_at">Date Joined</option>
                        <option value="name">Username</option>
                        <option value="total_xp">XP</option>
                        <option value="last_seen">Last Active</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-2">Sort Order</label>
                    <select id="sortOrder" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-2.5 focus:border-orange-400 focus:outline-none">
                        <option value="desc">Descending</option>
                        <option value="asc">Ascending</option>
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button id="applyFilters" class="w-full bg-orange-500 hover:bg-orange-600 text-white rounded-lg px-4 py-2.5 transition-colors">
                        <i class="fas fa-check mr-2"></i>Apply Filters
                    </button>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div x-data="acpBulk">
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-800">
                        <tr>
                            <th class="w-10 pl-6 py-3"><input type="checkbox" @change="toggleAll($event)" :checked="allChecked()" class="rounded border-zinc-600" aria-label="Select all members on this page"></th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">
                                <div class="flex items-center gap-2">
                                    <span>User</span>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'order' => request('order', 'desc') == 'asc' ? 'desc' : 'asc']) }}" class="text-zinc-500 hover:text-zinc-300">
                                        <i class="fas fa-sort"></i>
                                    </a>
                                </div>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">
                                <div class="flex items-center gap-2">
                                    <span>XP</span>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'total_xp', 'order' => request('order', 'desc') == 'asc' ? 'desc' : 'asc']) }}" class="text-zinc-500 hover:text-zinc-300">
                                        <i class="fas fa-sort"></i>
                                    </a>
                                </div>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">Level</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">Primary Group</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">
                                <div class="flex items-center gap-2">
                                    <span>Joined</span>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'order' => request('order', 'desc') == 'asc' ? 'desc' : 'asc']) }}" class="text-zinc-500 hover:text-zinc-300">
                                        <i class="fas fa-sort"></i>
                                    </a>
                                </div>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">
                                <div class="flex items-center gap-2">
                                    <span>Last Seen</span>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'last_seen', 'order' => request('order', 'desc') == 'asc' ? 'desc' : 'asc']) }}" class="text-zinc-500 hover:text-zinc-300">
                                        <i class="fas fa-sort"></i>
                                    </a>
                                </div>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-zinc-300 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($users as $user)
                        <tr class="hover:bg-zinc-800 transition-colors">
                            <td class="pl-6 py-4"><input type="checkbox" data-bulk-item value="{{ $user->id }}" x-model="selected" class="rounded border-zinc-600" aria-label="Select {{ $user->name }}"></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <img class="h-10 w-10 rounded-full" src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                                    <div class="ml-4">
                                        <div class="text-sm font-medium">{!! $user->styled_name !!}</div>
                                        <div class="text-sm text-zinc-400">{{ $user->steam_username ?? '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-300">
                                <span class="hidden md:inline">{{ $user->email }}</span>
                                <span class="md:hidden opacity-60">{{ Str::limit($user->email, 15) }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php $role = $user->getRoleNames()->first(); @endphp
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    @switch($role)
                                        @case('Admin') bg-orange-500 text-white @break
                                        @case('Moderator') bg-yellow-500 text-zinc-900 @break
                                        @default bg-zinc-700 text-zinc-300
                                    @endswitch">
                                    {{ $role ?? 'Member' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col gap-1">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        {{ $user->email_verified_at ? 'bg-orange-500/20 text-orange-300 border border-orange-600/30' : 'bg-yellow-500/20 text-yellow-300 border border-yellow-600/30' }}">
                                        <i class="fas {{ $user->email_verified_at ? 'fa-check' : 'fa-clock' }} mr-1"></i>
                                        {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                                    </span>
                                    
                                    @if($user->is_site_banned)
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-rose-500/20 text-rose-300 border border-rose-600/30">
                                            <i class="fas fa-ban mr-1"></i>Banned
                                        </span>
                                        @if($user->site_banned_until)
                                            <div class="text-zinc-400 text-xs">until {{ $user->site_banned_until->timezone(config('app.timezone'))->format('M j, Y') }}</div>
                                        @endif
                                    @else
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-orange-500/20 text-orange-300 border border-orange-600/30">
                                            <i class="fas fa-check-circle mr-1"></i>Active
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-300">
                                {{ number_format($user->total_xp ?? 0) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-300">
                                @if($user->level)
                                    <span class="px-2 py-1 text-xs font-medium rounded-full" style="background-color: {{ $user->level->color }}; color: #000;">{{ $user->level->name }}</span>
                                @else
                                    <span class="text-zinc-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @php $pg = method_exists($user, 'primaryGroup') ? $user->primaryGroup() : ($user->groups->first() ?? null); @endphp
                                @if($pg)
                                    {!! $pg->styled_name !!}
                                @else
                                    <span class="text-zinc-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-alt text-zinc-500 mr-2"></i>
                                    <span class="text-zinc-300">{{ $user->created_at->format('M j, Y') }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($user->last_seen)
                                    <div class="flex items-center">
                                        <span class="w-2 h-2 rounded-full {{ Carbon\Carbon::parse($user->last_seen)->gt(now()->subMinutes(15)) ? 'bg-green-400' : 'bg-zinc-400' }} mr-2"></span>
                                        <span class="text-zinc-300">{{ Carbon\Carbon::parse($user->last_seen)->diffForHumans() }}</span>
                                    </div>
                                @else
                                    <span class="text-zinc-500">Never</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex items-center gap-3">
                                <a href="{{ route('admin.users.edit', $user) }}" class="text-orange-400 hover:text-orange-300" title="Edit">
                                    <span class="material-icons">edit</span>
                                </a>
                                <button onclick="openUserActions({{ $user->id }}, @js($user->name), {{ $user->is_site_banned ? 'true' : 'false' }}, @js($user->member_title ?? ''), @json($user->user_permissions ?? []))"
                                        class="text-zinc-400 hover:text-white" title="Manage">
                                    <span class="material-icons">settings</span>
                                </button>
                                @if($user->is_site_banned)
                                    <button onclick="quickUnban({{ $user->id }})" class="text-orange-400 hover:text-orange-300" title="Unban"><span class="material-icons">lock_open</span></button>
                                @else
                                    <button onclick="quickBan({{ $user->id }})" class="text-rose-400 hover:text-rose-300" title="Ban"><span class="material-icons">block</span></button>
                                @endif
                                <a href="{{ route('profile.public', ['username' => $user->name]) }}"
                                   class="text-orange-400 hover:text-orange-300" title="View profile">
                                    <span class="material-icons">visibility</span>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="11" class="px-6 py-12 text-center text-sm text-zinc-400">
                            <span class="material-icons block text-3xl text-zinc-600">person_search</span>
                            No members match these filters.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <x-acp.bulk-bar id="members" :action="route('admin.users.bulk')" :actions="\App\Http\Requests\Admin\BulkMemberActionRequest::ACTIONS" noun="member"
                        confirm="Apply this action to the selected members? Administrators and your own account are never banned." />
        </div>

        <!-- Results & Pagination -->
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-sm text-zinc-400">
                Showing {{ $users->firstItem() ?? 0 }} to {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} users
                @if(request()->anyFilled(['search', 'role', 'email_status', 'ban_status']))
                    <a href="{{ route('admin.users.index') }}" class="text-orange-400 hover:underline ml-2">
                        <i class="fas fa-times-circle"></i> Clear filters
                    </a>
                @endif
            </div>
            
            <div class="pagination-container">
                {{ $users->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let currentUserId = null;
let currentUsername = null;
let currentIsBanned = false;

function openUserActions(userId, username, isBanned = false, memberTitle = '', userPerms = []) {
    currentUserId = userId;
    currentIsBanned = !!isBanned;

    currentUsername = username;

    const permsStr = Array.isArray(userPerms) ? userPerms.join(', ') : '';

    const modalHtml = `
        <div id="userActionsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 w-96">
                <h3 class="text-xl font-semibold text-white mb-4">Manage User: ${username}</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-zinc-400 mb-1">Set Role</label>
                        <select id="roleSelect" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-400">
                            <option value="Member">Member</option>
                            <option value="Moderator">Moderator</option>
                            <option value="Admin">Admin</option>
                        </select>
                        <button onclick="applyRole()" class="mt-3 w-full px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg transition-colors">Apply</button>
                    </div>
                    <div class="border-t border-zinc-800 pt-4">
                        <label class="block text-sm text-zinc-400 mb-1">Ban Reason</label>
                        <input id="banReason" type="text" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-400" placeholder="Optional reason..." />
                        <label class="block text-sm text-zinc-400 mb-1 mt-3">Ban Until (optional)</label>
                        <input id="banUntil" type="datetime-local" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-400" />
                        <div class="flex gap-2 mt-3">
                            <button onclick="banUser()" class="flex-1 px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-lg transition-colors" id="banBtn">Ban User</button>
                            <button onclick="unbanUser()" class="flex-1 px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded-lg transition-colors" id="unbanBtn">Unban User</button>
                        </div>
                    </div>

                    <div class="border-t border-zinc-800 pt-4">
                        <label class="block text-sm text-zinc-400 mb-1">Member Title</label>
                        <input id="memberTitleInput" type="text" value="${memberTitle?.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')}" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-400" placeholder="e.g. Legendary Sniper" />
                        <button onclick="saveMemberTitle()" class="mt-3 w-full px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg transition-colors">Save Member Title</button>
                    </div>

                    <div class="border-t border-zinc-800 pt-4">
                        <label class="block text-sm text-zinc-400 mb-1">User-specific Permissions (comma-separated)</label>
                        <textarea id="userPermsInput" rows="3" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-3 py-2 focus:border-orange-400" placeholder="can_like_posts, can_edit_membertitle">${permsStr}</textarea>
                        <button onclick="saveUserPermissions()" class="mt-3 w-full px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg transition-colors">Save Permissions</button>
                    </div>

                    <button onclick="toggleVerification()" class="w-full px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg transition-colors">
                        Toggle Email Verification
                    </button>
                    <button onclick="viewProfile()" class="w-full px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg transition-colors">
                        View Profile
                    </button>
                    <button onclick="closeUserActions()" class="w-full px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHtml);

    // Toggle ban/unban buttons based on status
    const banBtn = document.getElementById('banBtn');
    const unbanBtn = document.getElementById('unbanBtn');
    if (banBtn && unbanBtn) {
        banBtn.style.display = currentIsBanned ? 'none' : 'block';
        unbanBtn.style.display = currentIsBanned ? 'block' : 'none';
    }
}

function closeUserActions() {
    const modal = document.getElementById('userActionsModal');
    if (modal) modal.remove();
}

function applyRole() {
    if (!currentUserId) return;
    const role = document.getElementById('roleSelect').value;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const requests = [];

    if (role === 'Member') {
        // Remove Admin and Moderator roles
        requests.push(fetch(`/admin/users/${currentUserId}/remove-role`, {
            method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' }, body: JSON.stringify({ role: 'Admin' })
        }));
        requests.push(fetch(`/admin/users/${currentUserId}/remove-role`, {
            method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' }, body: JSON.stringify({ role: 'Moderator' })
        }));
    } else {
        // Ensure only one elevated role
        const other = role === 'Admin' ? 'Moderator' : 'Admin';
        requests.push(fetch(`/admin/users/${currentUserId}/remove-role`, {
            method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' }, body: JSON.stringify({ role: other })
        }));
        requests.push(fetch(`/admin/users/${currentUserId}/assign-role`, {
            method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' }, body: JSON.stringify({ role })
        }));
    }

    Promise.all(requests).then(() => location.reload());
}

function toggleVerification() {
    if (!currentUserId) return;

    fetch(`/admin/users/${currentUserId}/toggle-verification`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

function banUser() {
    if (!currentUserId) return;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const reason = (document.getElementById('banReason')?.value || '').trim();
    const until = document.getElementById('banUntil')?.value || '';
    fetch(`/admin/users/${currentUserId}/ban`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
        body: JSON.stringify({ reason, until })
    }).then(() => location.reload());
}

function unbanUser() {
    if (!currentUserId) return;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    fetch(`/admin/users/${currentUserId}/unban`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' }
    }).then(() => location.reload());
}

function quickBan(userId){
    if(!confirm('Ban this user now?')) return;
    fetch(`/admin/users/${userId}/ban`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/json' },
        body: JSON.stringify({})
    }).then(()=>location.reload());
}

function quickUnban(userId){
    if(!confirm('Unban this user now?')) return;
    fetch(`/admin/users/${userId}/unban`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/json' }
    }).then(()=>location.reload());
}

function viewProfile() {
    if (!currentUsername) return;
    window.location.href = `/profile/${currentUsername}`;
}

function saveMemberTitle(){
    if(!currentUserId) return;
    const title = document.getElementById('memberTitleInput')?.value || '';
    fetch(`/admin/users/${currentUserId}/member-title`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ member_title: title })
    }).then(r=>r.json()).then(d=>{ if(d.success){ location.reload(); } });
}

function saveUserPermissions(){
    if(!currentUserId) return;
    const raw = document.getElementById('userPermsInput')?.value || '';
    const perms = raw.split(',').map(s=>s.trim()).filter(Boolean);
    fetch(`/admin/users/${currentUserId}/permissions`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ permissions: perms })
    }).then(r=>r.json()).then(d=>{ if(d.success){ location.reload(); } });
}

// Close modal on outside click
document.addEventListener('click', function(e) {
    if (e.target.id === 'userActionsModal') {
        closeUserActions();
    }
});
</script>
@endpush

@include('admin.users.scripts')
@endsection
