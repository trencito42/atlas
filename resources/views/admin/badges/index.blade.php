@extends('admin.layouts.app')

@section('content')
    
    
<div class="max-w-6xl mx-auto p-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-white">Badges</h1>
        <form method="post" action="{{ route('admin.badges.import') }}">
            @csrf
            <button class="px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded">Import from storage/badges</button>
        </form>
    </div>

    @if(session('status'))
        <div class="mb-4 p-3 bg-orange-500/10 text-orange-300 border border-orange-700/30 rounded">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-rose-500/10 text-rose-300 border border-rose-700/30 rounded">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
        <table class="min-w-full divide-y divide-zinc-800">
            <thead>
                <tr class="text-left text-zinc-400">
                    <th class="px-4 py-3">Preview</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Active</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @foreach($badges as $badge)
                <tr class="text-zinc-200">
                    <td class="px-4 py-3"><img src="{{ $badge->image_path }}" alt="{{ $badge->name }}" class="h-100  object-contain"></td>
                    <td class="px-4 py-3">{{ $badge->name }}</td>
                    <td class="px-4 py-3 text-zinc-400">{{ $badge->slug }}</td>
                    <td class="px-4 py-3">{{ $badge->is_active ? 'Yes' : 'No' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $badges->withQueryString()->links() }}</div>
    </div>

    <div class="mt-10 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-5">
            <h2 class="text-lg font-semibold text-white mb-4">Assign badge to user</h2>
            <form method="get" action="{{ route('admin.badges.index') }}" class="mb-3 flex gap-2">
                <input type="text" id="assign-user-search" name="q" class="flex-1 bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-zinc-100" placeholder="Search users..." value="{{ request('q') }}">
                <button class="px-3 py-2 bg-zinc-700 text-white rounded">Search</button>
            </form>
            <div id="assign-users-results" class="space-y-2">
                @if(!empty($users))
                    @foreach($users as $u)
                        <div class="p-3 bg-zinc-800/50 rounded border border-zinc-700 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <img src="{{ $u->avatar_url }}" class="w-8 h-8 rounded-full"/>
                                <span class="text-zinc-200">{{ $u->name }}</span>
                            </div>
                            <form method="post" action="{{ route('admin.badges.assign') }}" class="flex items-center gap-2" onsubmit="if(!this.querySelector('input[name=badge_id]').value){alert('Pick a badge first');return false}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $u->id }}">
                                <input type="hidden" name="badge_id" id="badge_id_for_{{ $u->id }}" value="">
                                <button type="button" class="px-2 py-1 bg-zinc-700 text-zinc-100 rounded" onclick="openBadgePicker({{ $u->id }})">Choose badge</button>
                                <span id="badge_preview_for_{{ $u->id }}" class="text-zinc-400 text-xs"></span>

                                <input type="text" name="note" placeholder="Note (opt)" class="bg-zinc-800 border border-zinc-700 text-zinc-100 rounded px-2 py-1">
                                <button class="px-3 py-1 bg-orange-600 hover:bg-orange-500 text-white rounded">Assign</button>
                            </form>
                        </div>
                    @endforeach
                @endif
            </div
        </div>
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-5">
            <h2 class="text-lg font-semibold text-white mb-4">Revoke badge</h2>
            <form method="post" action="{{ route('admin.badges.revoke') }}" class="space-y-3" onsubmit="return ensureRevokeInputs()">
                @csrf
                <div class="space-y-2">
                    <div>
                        <div class="text-xs text-zinc-400 mb-1">Choose user</div>
                        <input type="text" id="revoke-user-search" class="w-full bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-zinc-100" placeholder="Type a username...">
                        <input type="hidden" name="user_id" id="revoke_user_id" value="">
                        <div id="revoke-user-picked" class="mt-2 text-sm text-zinc-300"></div>
                        <div id="revoke-users-results" class="mt-2 space-y-2"></div>
                    </div>
                    <div>
                        <div class="text-xs text-zinc-400 mb-1">Choose badge</div>
                        <div class="flex items-center gap-2">
                            <input type="hidden" name="badge_id" id="revoke_badge_id" value="">
                            <button type="button" class="px-2 py-1 bg-zinc-700 text-zinc-100 rounded" onclick="openBadgePickerFor('revoke')">Choose badge</button>
                            <span id="revoke_badge_preview" class="text-zinc-400 text-xs"></span>
                        </div>
                    </div>
                </div>

    <div id="badge-picker-overlay" class="fixed inset-0 bg-black/70 hidden z-50">
        <div class="max-w-4xl mx-auto bg-zinc-900 border border-zinc-800 rounded-lg mt-20 p-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-white text-lg">Pick a badge</h3>
                <button class="text-zinc-400 hover:text-white" onclick="closeBadgePicker()">✕</button>
            </div>
            <input type="text" id="badge_search" placeholder="Search badges..." class="w-full bg-zinc-800 border border-zinc-700 text-zinc-100 rounded px-3 py-2 mb-3">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-[60vh] overflow-y-auto" id="badge_grid">
                @foreach(\App\Models\Badge::orderBy('name')->get() as $b)
                    <button type="button" class="group border border-zinc-700 rounded p-2 hover:border-orange-500 text-left" data-badge-id="{{ $b->id }}" data-badge-name="{{ $b->name }}" data-badge-image="{{ $b->image_path }}" onclick="selectBadge(this)">
                        <img src="{{ $b->image_path }}" alt="{{ $b->name }}" class="h-12 mx-auto mb-2"/>
                        <div class="text-xs text-zinc-300 group-hover:text-white truncate">{{ $b->name }}</div>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        let currentBadgeUserId = null;
        let revokeTarget = false;
        function openBadgePicker(userId){
            revokeTarget = false;
            currentBadgeUserId = userId;
            document.getElementById('badge-picker-overlay').classList.remove('hidden');
            document.getElementById('badge_search').value = '';
            filterBadges('');
        }
        function openBadgePickerFor(mode){
            revokeTarget = (mode === 'revoke');
            currentBadgeUserId = null;
            document.getElementById('badge-picker-overlay').classList.remove('hidden');
            document.getElementById('badge_search').value = '';
            filterBadges('');
        }
        function closeBadgePicker(){
            document.getElementById('badge-picker-overlay').classList.add('hidden');
            currentBadgeUserId = null;
            revokeTarget = false;
        }
        function selectBadge(el){
            const id = el.getAttribute('data-badge-id');
            const name = el.getAttribute('data-badge-name');
            const img = el.getAttribute('data-badge-image');
            if(revokeTarget){
                const input = document.getElementById('revoke_badge_id');
                const preview = document.getElementById('revoke_badge_preview');
                if(input){ input.value = id; }
                if(preview){ preview.innerHTML = `<img src="${esc(img)}" class="inline h-5 align-[-2px]"> <span class=\"ml-1\">${esc(name)}</span>`; }
            } else if (currentBadgeUserId) {
                const input = document.getElementById('badge_id_for_' + currentBadgeUserId);
                const preview = document.getElementById('badge_preview_for_' + currentBadgeUserId);
                if(input){ input.value = id; }
                if(preview){ preview.innerHTML = `<img src="${esc(img)}" class="inline h-5 align-[-2px]"> <span class=\"ml-1\">${esc(name)}</span>`; }
            }
            closeBadgePicker();
        }
        function filterBadges(q){
            q = (q || '').toLowerCase();
            const items = document.querySelectorAll('#badge_grid [data-badge-id]');
            items.forEach((it)=>{
                const name = it.getAttribute('data-badge-name')?.toLowerCase() || '';
                it.style.display = name.includes(q) ? '' : 'none';
            });
        }
        function renderAssignResults(users){
            const box = document.getElementById('assign-users-results');
            if(!box) return;
            if(!users || !users.length){ box.innerHTML = '<div class="text-zinc-400 text-sm">No users found</div>'; return; }
            box.innerHTML = users.map(u => `
                <div class=\"p-3 bg-zinc-800/50 rounded border border-zinc-700 flex items-center justify-between\">
                    <div class=\"flex items-center gap-3\">
                        <img src=\"${esc(u.avatar_url)}\" class=\"w-8 h-8 rounded-full\"/>
                        <span class=\"text-zinc-200\">${esc(u.name)}</span>
                    </div>
                    <form method=\"post\" action=\"/admin/badges/assign\" class=\"flex items-center gap-2\" onsubmit=\"if(!this.querySelector('input[name=badge_id]').value){alert('Pick a badge first');return false}\">
                        <input type=\"hidden\" name=\"_token\" value=\"${document.querySelector('meta[name=csrf-token]')?.content || ''}\" />
                        <input type=\"hidden\" name=\"user_id\" value=\"${u.id}\">
                        <input type=\"hidden\" name=\"badge_id\" id=\"badge_id_for_${u.id}\" value=\"\">
                        <button type=\"button\" class=\"px-2 py-1 bg-zinc-700 text-zinc-100 rounded\" onclick=\"openBadgePicker(${u.id})\">Choose badge</button>
                        <span id=\"badge_preview_for_${u.id}\" class=\"text-zinc-400 text-xs\"></span>
                        <input type=\"text\" name=\"note\" placeholder=\"Note (opt)\" class=\"bg-zinc-800 border border-zinc-700 text-zinc-100 rounded px-2 py-1\">
                        <button class=\"px-3 py-1 bg-orange-600 hover:bg-orange-500 text-white rounded\">Assign</button>
                    </form>
                </div>
            `).join('');
        }
        function renderRevokeResults(users){
            const list = document.getElementById('revoke-users-results');
            if(!list) return;
            if(!users || !users.length){ list.innerHTML = ''; return; }
            list.innerHTML = users.slice(0,5).map(u => `
                <button type=\"button\" class=\"w-full text-left p-2 bg-zinc-800 border border-zinc-700 rounded hover:bg-zinc-700 flex items-center gap-2\" onclick=\"pickRevokeUser(${Number(u.id)}, ${esc(JSON.stringify(u.name))}, ${esc(JSON.stringify(u.avatar_url || ''))})\">
                    <img src=\"${esc(u.avatar_url)}\" class=\"w-6 h-6 rounded-full\"/>
                    <span class=\"text-zinc-200\">${esc(u.name)}</span>
                </button>
            `).join('');
        }
        function pickRevokeUser(id, name, avatar){
            const input = document.getElementById('revoke_user_id');
            const picked = document.getElementById('revoke-user-picked');
            const list = document.getElementById('revoke-users-results');
            if(input){ input.value = id; }
            if(picked){ picked.innerHTML = `<img src="${esc(avatar)}" class="w-6 h-6 rounded-full inline"> <span class=\"ml-1\">${esc(name)}</span>`; }
            if(list){ list.innerHTML = ''; }
        }
        function ensureRevokeInputs(){
            const u = document.getElementById('revoke_user_id')?.value;
            const b = document.getElementById('revoke_badge_id')?.value;
            if(!u || !b){ alert('Please pick a user and a badge'); return false; }
            return true;
        }
        function debounce(fn, ms){ let t; return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn(...args), ms); } }
        document.addEventListener('DOMContentLoaded', ()=>{
            const search = document.getElementById('badge_search');
            if(search){ search.addEventListener('input', (e)=> filterBadges(e.target.value)); }

            const assignSearch = document.getElementById('assign-user-search');
            if(assignSearch){
                assignSearch.addEventListener('input', debounce(async (e)=>{
                    const q = e.target.value.trim();
                    if(!q){ return; }
                    try{
                        const res = await fetch(`/admin/badges?ajax=1&q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' }});
                        if(!res.ok) return; const data = await res.json();
                        renderAssignResults(data);
                    }catch(_e){}
                }, 250));
            }
            const revokeSearch = document.getElementById('revoke-user-search');
            if(revokeSearch){
                revokeSearch.addEventListener('input', debounce(async (e)=>{
                    const q = e.target.value.trim();
                    if(!q){ document.getElementById('revoke-users-results').innerHTML=''; return; }
                    try{
                        const res = await fetch(`/admin/badges?ajax=1&q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' }});
                        if(!res.ok) return; const data = await res.json();
                        renderRevokeResults(data);
                    }catch(_e){}
                }, 250));
            }
        });
    </script>
    @endpush

                <button class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded">Revoke</button>
            </form>
        </div>
    </div>
</div>
@endsection

