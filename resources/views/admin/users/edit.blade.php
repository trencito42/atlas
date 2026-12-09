@extends('admin.layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
      <div class="flex items-center gap-4">
        <div class="w-14 h-14 rounded-2xl overflow-hidden border border-zinc-700 bg-zinc-800">
          <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover" />
        </div>
        <div>
          <h1 class="text-3xl font-black text-white flex items-center gap-3">
            <span class="inline-flex items-center justify-center w-7 h-7 rounded bg-orange-500/20 border border-orange-500/40">
              <i class="material-icons text-orange-400 text-base">manage_accounts</i>
            </span>
            Manage User: {{ $user->name }}
          </h1>
          <div class="text-zinc-400 flex items-center gap-4 mt-1">
            <span><i class="material-icons !text-sm mr-1 align-middle">alternate_email</i>{{ $user->email }}</span>
            <span class="hidden sm:inline">•</span>
            <span class="inline-flex items-center gap-1">
              <i class="material-icons !text-sm">schedule</i>
              Joined {{ $user->created_at->diffForHumans() }}
            </span>
            <span class="hidden sm:inline">•</span>
            <span class="inline-flex items-center gap-1">
              <i class="material-icons !text-sm">insights</i>
              Level {{ $user->level?->sort_order ?? '—' }} · {{ number_format($user->total_xp ?? 0) }} XP
            </span>
          </div>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        @foreach($user->getRoleNames() as $role)
          <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-800 border border-zinc-700 text-zinc-200">{{ $role }}</span>
        @endforeach
        @if(($user->getRoleNames() ?? collect())->isEmpty())
          <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-800 border border-zinc-700 text-zinc-400">No Role</span>
        @endif
        @if($user->is_site_banned)
          <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-500/20 border border-rose-500/40 text-rose-400">Banned</span>
        @else
          <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-orange-500/20 border border-orange-500/40 text-orange-400">Active</span>
        @endif
      </div>
    </div>

    @if(session('status'))
      <div class="mb-6 p-4 bg-orange-500/15 border border-orange-500/30 text-orange-300 rounded-xl">
        <i class="fas fa-check-circle mr-2"></i>{{ session('status') }}
      </div>
    @endif
    @if(session('success'))
      <div class="mb-6 p-4 bg-orange-500/15 border border-orange-500/30 text-orange-300 rounded-xl">
        <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
      </div>
    @endif
    @if(session('error'))
      <div class="mb-6 p-4 bg-rose-500/15 border border-rose-500/30 text-rose-300 rounded-xl">
        <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('error') }}
      </div>
    @endif
    @if($errors->any())
      <div class="mb-6 p-4 bg-rose-500/15 border border-rose-500/30 text-rose-300 rounded-xl">
        <i class="fas fa-exclamation-circle mr-2"></i>{{ $errors->first() }}
      </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Left: Quick Actions & Status -->
      <div class="lg:col-span-1 space-y-6">
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
          <h2 class="text-white font-semibold mb-4 flex items-center"><i class="material-icons text-orange-400 mr-2">bolt</i>Quick Actions</h2>
          <div class="space-y-3">
            <form method="POST" action="{{ route('admin.users.toggle-verification', $user) }}">
              @csrf
              <button class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-zinc-700 bg-zinc-800 hover:bg-zinc-700 text-white text-sm">
                <i class="material-icons !text-base mr-2">verified_user</i>
                {{ $user->email_verified_at ? 'Unverify Email' : 'Verify Email' }}
              </button>
            </form>

            @if($user->is_site_banned)
              <form method="POST" action="{{ route('admin.users.unban', $user) }}">
                @csrf
                <button class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-orange-700 bg-orange-600 hover:bg-orange-500 text-white text-sm">
                  <i class="material-icons !text-base mr-2">lock_open</i>Unban User
                </button>
              </form>
              <div class="text-xs text-zinc-400 mt-2">
                <div>Banned at: {{ optional($user->site_banned_at)->format('Y-m-d H:i') ?? '—' }}</div>
                <div>Until: {{ optional($user->site_banned_until)->format('Y-m-d H:i') ?? '—' }}</div>
                <div>Reason: {{ $user->site_ban_reason ?? '—' }}</div>
              </div>
            @else
              <form method="POST" action="{{ route('admin.users.ban', $user) }}" class="space-y-3">
                @csrf
                <div>
                  <label class="block text-xs text-zinc-400 mb-1">Reason (optional)</label>
                  <input name="reason" type="text" maxlength="255" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm" placeholder="e.g. spam or abuse" />
                </div>
                <div>
                  <label class="block text-xs text-zinc-400 mb-1">Ban until (optional)</label>
                  <input name="until" type="datetime-local" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm" />
                </div>
                <button class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-rose-700 bg-rose-600 hover:bg-rose-500 text-white text-sm">
                  <i class="material-icons !text-base mr-2">gavel</i>Ban User
                </button>
              </form>
            @endif
          </div>
        </div>

        <!-- XP Multiplier Management -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
          <h2 class="text-white font-semibold mb-4 flex items-center">
            <i class="material-icons text-purple-400 mr-2">trending_up</i>XP Multiplier
          </h2>
          <div class="space-y-3">
            @php
              $multiplierInfo = $user->getActiveXpMultiplierSource();
            @endphp
            
            <div class="text-sm text-zinc-300">
              <div class="mb-2">
                <span class="text-zinc-400">Current Multiplier:</span>
                <span class="font-semibold text-purple-400">{{ number_format($user->xpMultiplier(), 2) }}x</span>
              </div>
              
              @if($multiplierInfo['type'] === 'individual')
                <div class="bg-purple-900/30 border border-purple-800/50 rounded-lg p-3 mb-3">
                  <div class="text-xs text-purple-200 mb-1">Individual Boost Active</div>
                  @if($multiplierInfo['reason'])
                    <div class="text-xs text-zinc-400 mb-1">Reason: {{ $multiplierInfo['reason'] }}</div>
                  @endif
                  @if($multiplierInfo['expires_at'])
                    <div class="text-xs text-zinc-400">Expires: {{ $multiplierInfo['expires_at']->format('M d, Y H:i') }}</div>
                  @endif
                </div>
                
                <form method="POST" action="{{ route('admin.users.xp-multiplier.remove', $user) }}" class="mb-3">
                  @csrf
                  @method('DELETE')
                  <button class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-red-700 bg-red-600 hover:bg-red-500 text-white text-sm">
                    <i class="material-icons !text-base mr-2">remove</i>Remove Individual Boost
                  </button>
                </form>
              @elseif($multiplierInfo['type'] === 'group')
                <div class="bg-orange-900/30 border border-orange-800/50 rounded-lg p-3 mb-3">
                  <div class="text-xs text-orange-200">From Group: {{ $multiplierInfo['group']->name ?? 'Unknown' }}</div>
                </div>
              @else
                <div class="text-xs text-zinc-400 mb-3">No active multiplier</div>
              @endif
            </div>

            <form method="POST" action="{{ route('admin.users.xp-multiplier.set', $user) }}" class="space-y-3">
              @csrf
              <div>
                <label class="block text-xs text-zinc-400 mb-1">Set Individual Multiplier</label>
                <input name="multiplier" type="number" step="0.01" min="0" max="10" 
                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm" 
                       placeholder="1.5" />
              </div>
              <div>
                <label class="block text-xs text-zinc-400 mb-1">Expires At (optional)</label>
                <input name="expires_at" type="datetime-local" 
                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm" />
              </div>
              <div>
                <label class="block text-xs text-zinc-400 mb-1">Reason (optional)</label>
                <input name="reason" type="text" maxlength="255"
                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm" 
                       placeholder="Event reward, VIP bonus, etc." />
              </div>
              <button class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-purple-700 bg-purple-600 hover:bg-purple-500 text-white text-sm">
                <i class="material-icons !text-base mr-2">star</i>Set XP Boost
              </button>
            </form>
          </div>
        </div>

        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
          <h2 class="text-white font-semibold mb-4 flex items-center"><i class="material-icons text-blue-400 mr-2">info</i>Quick Info</h2>
          <ul class="text-zinc-300 text-sm space-y-2">
            <li>Joined: <span class="text-zinc-400">{{ $user->created_at->format('M j, Y') }}</span></li>
            <li>Last Seen: <span class="text-zinc-400">{{ optional($user->last_seen)->diffForHumans() ?? 'Unknown' }}</span></li>
            <li>Status: {!! $user->is_site_banned ? '<span class="text-rose-400">Banned</span>' : '<span class="text-orange-400">Active</span>' !!}</li>
            <li>Posts: <span class="text-zinc-400">{{ $user->posts()->count() }}</span></li>
            <li>Topics: <span class="text-zinc-400">{{ $user->topics()->count() }}</span></li>
            <li>Likes Given: <span class="text-zinc-400">{{ $user->likesGiven()->count() }}</span></li>
            <li>Likes Received: <span class="text-zinc-400">{{ $user->posts()->withCount('likes')->get()->sum('likes_count') }}</span></li>
            <li>Groups:
              <div class="mt-2 flex flex-wrap gap-2">
                @foreach(($user->groups ?? collect()) as $g)
                  {!! $g->styled_name !!}
                @endforeach
                @if(($user->groups ?? collect())->isEmpty())
                  <span class="text-zinc-500 text-xs">No groups</span>
                @endif
              </div>
            </li>
          </ul>
          <a href="{{ route('admin.groups.index') }}" class="inline-flex items-center text-orange-400 hover:text-orange-300 text-sm mt-3"><i class="fas fa-users-cog mr-2"></i>Manage Groups</a>
        </div>
      </div>

      <!-- Right: Forms -->
      <div class="lg:col-span-2 space-y-8">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
          @csrf
          @method('PUT')

          <h2 class="text-white font-semibold mb-6 flex items-center">
            <i class="material-icons text-orange-400 mr-2">settings</i>Account & Profile
          </h2>

          <div class="grid md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm text-zinc-300 mb-1">Username</label>
              <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="32" minlength="3" required class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
            </div>
            <div>
              <label class="block text-sm text-zinc-300 mb-1">Email</label>
              <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
            </div>
          </div>

          <div class="grid md:grid-cols-2 gap-6 mt-6">
            <div>
              <label class="block text-sm text-zinc-300 mb-1">Password <span class="text-xs text-zinc-400">(leave blank to keep)</span></label>
              <input type="password" name="password" autocomplete="new-password" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
              <input type="password" name="password_confirmation" autocomplete="new-password" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 mt-2 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
            </div>
            <div>
              <label class="block text-sm text-zinc-300 mb-1">Member Title</label>
              <input type="text" name="member_title" value="{{ old('member_title', $user->member_title) }}" maxlength="50" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
              <p class="text-xs text-zinc-400 mt-2">Posts required: <span class="text-orange-400">{{ $postsRequired }}</span> • User has <span class="text-orange-400">{{ $postsCount }}</span> posts.</p>
            </div>
          </div>

          <div class="grid md:grid-cols-2 gap-6 mt-6">
            <div>
              <label class="block text-sm text-zinc-300 mb-1">Total XP</label>
              <input type="number" name="total_xp" value="{{ old('total_xp', $user->total_xp ?? 0) }}" min="0" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
              <p class="text-xs text-zinc-400 mt-2">Calculated XP: <span class="text-orange-400">{{ $user->calculated_xp }}</span> • Posts: <span class="text-orange-400">{{ $user->post_xp }}</span> • Likes received: <span class="text-orange-400">{{ $user->likes_received_xp }}</span> • Likes given: <span class="text-orange-400">{{ $user->likes_sent_xp }}</span></p>
            </div>
            <div>
              <label class="block text-sm text-zinc-300 mb-2">Roles</label>
              @php
                $availableRoles = ['Admin', 'Moderator', 'Member'];
                $oldRoles = old('roles', $user->getRoleNames()->toArray());
              @endphp
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($availableRoles as $role)
                <label class="flex items-center justify-between p-3 rounded-xl border border-zinc-700 bg-zinc-900/50">
                  <span class="text-zinc-300">{{ $role }}</span>
                  <input type="checkbox" name="roles[]" value="{{ $role }}" class="w-5 h-5 rounded border-zinc-600" @checked(in_array($role, $oldRoles)) />
                </label>
                @endforeach
              </div>
              <p class="text-xs text-zinc-500 mt-2">Roles determine permissions and primary group.</p>
            </div>
          </div>

          <div class="mt-8">
            <label class="block text-sm text-zinc-300 mb-2">User-specific Permissions</label>
            <div x-data="{ q: '' }" class="space-y-3">
              <input type="text" x-model="q" placeholder="Filter permissions..." class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm" />
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-[420px] overflow-y-auto pr-1">
                @foreach(config('permissions') as $section => $items)
                  @if($section === 'hierarchy') @continue @endif
                  <div class="p-3 rounded-xl border border-zinc-700 bg-zinc-900/50">
                    <div class="flex items-center justify-between mb-2">
                      <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-400">{{ ucfirst($section) }}</h4>
                    </div>
                    <div class="space-y-2">
                      @php $userPerms = old('user_permissions', $user->user_permissions ?? []); @endphp
                      @foreach($items as $perm)
                        <label class="flex items-center justify-between gap-2 text-sm" :class="q && '{{ $perm }}'.indexOf(q) === -1 ? 'hidden' : ''">
                          <span class="text-zinc-300">{{ $perm }}</span>
                          <input type="checkbox" name="user_permissions[]" value="{{ $perm }}" class="w-5 h-5 rounded border-zinc-600" @checked(in_array($perm, $userPerms)) />
                        </label>
                      @endforeach
                    </div>
                  </div>
                @endforeach
              </div>
              <p class="text-xs text-zinc-500">Per-user overrides take precedence over group permissions. Wildcards like <code>category.*</code> can be added later.</p>
            </div>
          </div>

          <div class="flex justify-end gap-3 mt-8">
            <a href="{{ route('admin.users.index') }}" class="px-5 py-3 rounded-xl border border-zinc-700 bg-zinc-800 hover:bg-zinc-700 text-zinc-200"><i class="fas fa-arrow-left mr-2"></i>Back</a>
            <button type="submit" class="px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium"><i class="fas fa-save mr-2"></i>Save Changes</button>
          </div>
        </form>

        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
          <h2 class="text-white font-semibold mb-4 flex items-center"><i class="material-icons text-zinc-400 mr-2">tune</i>Member Title Requirement (Global)</h2>
          <form method="POST" action="{{ route('admin.settings.membertitle') }}" class="flex items-end gap-3">
            @csrf
            <div>
              <label class="block text-sm text-zinc-300 mb-1">Posts required to edit Member Title</label>
              <input type="number" min="0" name="membertitle_posts_required" value="{{ old('membertitle_posts_required', $postsRequired) }}" class="w-40 bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
            </div>
            <button class="px-4 py-3 bg-zinc-800 hover:bg-zinc-700 text-zinc-200 rounded-xl border border-zinc-700">Save Setting</button>
          </form>
          <p class="text-xs text-zinc-500 mt-2">Applies in Profile → Member Title when the user has permission <code class="text-orange-400">can_edit_membertitle</code>.</p>
        </div>
      </div>
    </div>

  </div>
</div>
@endsection
