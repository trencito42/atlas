@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto p-6">
    <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
        <h1 class="text-2xl font-semibold text-white mb-4">Submit Unban Appeal</h1>
        <form method="POST" action="{{ route('appeals.store') }}" class="space-y-4">
            @csrf
            
            <!-- User Information -->
            <div class="bg-zinc-800/50 p-4 rounded-lg mb-4">
                <h3 class="text-white font-medium mb-2">User Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-zinc-300 mb-1">Username</label>
                        <div class="px-3 py-2 bg-zinc-700 border border-zinc-600 rounded text-white">
                            {{ $user->name }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-300 mb-1">Steam ID</label>
                        <div class="px-3 py-2 bg-zinc-700 border border-zinc-600 rounded text-white">
                            {{ $user->steam_id ?? 'Not linked' }}
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Appeal Type -->
            <div>
                <label class="block text-sm text-zinc-300 mb-1">Appeal Type</label>
                <div class="flex space-x-4 mt-1">
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="appeal_type" value="site" class="mr-2 text-orange-500" checked onchange="toggleServerSelection()">
                        <span class="text-white">Website Ban</span>
                    </label>
                    <label class="flex items-center cursor-pointer">
                        <input type="radio" name="appeal_type" value="server" class="mr-2 text-orange-500" onchange="toggleServerSelection()">
                        <span class="text-white">Game Server Ban</span>
                    </label>
                </div>
            </div>
            
            <!-- Server Selection (shown only for server bans) -->
            <div id="serverSelection" class="hidden">
                <label class="block text-sm text-zinc-300 mb-1">Select Server</label>
                <select name="server_id" class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded text-white">
                    <option value="">-- Select a Server --</option>
                    @foreach($servers as $server)
                    <option value="{{ $server->id }}">{{ $server->name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-zinc-500 mt-1">Select the server you were banned from</p>
                
                <div class="mt-3">
                    <label class="block text-sm text-zinc-300 mb-1">SourceBans Ban ID (if known)</label>
                    <input type="number" name="sb_bid" value="{{ old('sb_bid', $sb_bid) }}" class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded text-white">
                    <p class="text-xs text-zinc-500 mt-1">The numeric ID of your ban from SourceBans</p>
                </div>
            </div>
            
            <div>
                <label class="block text-sm text-zinc-300 mb-1">Reason for Appeal</label>
                <input type="text" name="reason" value="{{ old('reason') }}" class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded text-white" placeholder="e.g. Wrongful ban, I've learned my lesson, etc.">
            </div>
            
            <div>
                <label class="block text-sm text-zinc-300 mb-1">Appeal Message</label>
                <textarea name="message" rows="6" class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded text-white" required>{{ old('message') }}</textarea>
                <p class="text-xs text-zinc-500 mt-1">Please include any context, evidence, and why you believe the ban should be lifted.</p>
            </div>
            
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('appeals.index') }}" class="px-4 py-2 bg-zinc-700 text-white rounded">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded">Submit Appeal</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleServerSelection() {
    const serverSection = document.getElementById('serverSelection');
    const appealType = document.querySelector('input[name="appeal_type"]:checked').value;
    
    if (appealType === 'server') {
        serverSection.classList.remove('hidden');
    } else {
        serverSection.classList.add('hidden');
    }
}
</script>
@endsection

