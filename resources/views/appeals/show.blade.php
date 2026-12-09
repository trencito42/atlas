@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto p-6">
    <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-white">Appeal #{{ $appeal->id }}</h1>
            <span class="px-2 py-1 text-xs rounded 
                {{ $appeal->status === 'pending' ? 'bg-yellow-800 text-yellow-200' : 
                   ($appeal->status === 'approved' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200') }}">
                {{ ucfirst($appeal->status) }}
            </span>
        </div>

        <div class="text-zinc-400 text-sm">Submitted {{ $appeal->created_at->diffForHumans() }} by {{ optional($appeal->user)->name ?? $appeal->steam_id }}</div>

        <!-- Appeal Info -->
        <div class="bg-zinc-800/50 rounded-lg p-4 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <span class="text-zinc-500 text-sm">Appeal Type:</span>
                    <div class="text-white">{{ ucfirst($appeal->appeal_type ?? 'Site') }} Ban</div>
                </div>
                @if($appeal->server)
                <div>
                    <span class="text-zinc-500 text-sm">Server:</span>
                    <div class="text-white">{{ $appeal->server->name }}</div>
                </div>
                @endif
                @if($appeal->sb_bid)
                <div>
                    <span class="text-zinc-500 text-sm">SourceBans Ban ID:</span>
                    <div class="text-white">{{ $appeal->sb_bid }}</div>
                </div>
                @endif
                @if($appeal->reason)
                <div class="col-span-1 md:col-span-2">
                    <span class="text-zinc-500 text-sm">Reason for Appeal:</span>
                    <div class="text-white">{{ $appeal->reason }}</div>
                </div>
                @endif
            </div>
        </div>

        <!-- Appeal Message -->
        <div>
            <div class="text-zinc-500 text-sm mb-2">Appeal Message:</div>
            <div class="text-zinc-200 whitespace-pre-line bg-zinc-800/50 rounded-lg p-4">{{ $appeal->message }}</div>
        </div>

        @if($appeal->status !== 'pending')
        <div class="border-t border-zinc-800 pt-4 text-zinc-400 text-sm">
            <div class="flex items-center mb-2">
                <span class="material-icons mr-1 text-{{ $appeal->status === 'approved' ? 'orange' : 'rose' }}-500">
                    {{ $appeal->status === 'approved' ? 'check_circle' : 'cancel' }}
                </span>
                <span>Appeal {{ $appeal->status }} {{ $appeal->reviewed_at ? $appeal->reviewed_at->diffForHumans() : '' }}</span>
            </div>
            @if($appeal->reviewer)
            <div>
                Reviewed by: {{ $appeal->reviewer->name }}
            </div>
            @endif
        </div>
        @endif

        @if(auth()->check() && auth()->user()->hasRole(['Admin','Moderator']) && $appeal->status === 'pending')
            <div class="border-t border-zinc-700 pt-4 mt-2">
                <h3 class="text-lg font-medium text-white mb-2">Admin Actions</h3>
                <form method="POST" action="{{ route('appeals.admin.update-status', $appeal) }}" class="flex items-center gap-3">
                    @csrf
                    <input type="hidden" name="status" value="approved" />
                    <button type="button" onclick="submitForm(this, 'approved')" class="px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded flex items-center">
                        <span class="material-icons mr-1">check</span> Approve & Unban
                    </button>
                    <button type="button" onclick="submitForm(this, 'denied')" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded flex items-center">
                        <span class="material-icons mr-1">close</span> Deny
                    </button>
                </form>
            </div>
        @endif

        <div class="mt-4 flex justify-between">
            <a href="{{ route('appeals.index') }}" class="text-orange-400 hover:text-orange-300 flex items-center">
                <span class="material-icons mr-1">arrow_back</span> Back to Appeals
            </a>
            @if($appeal->status === 'denied' && auth()->id() === $appeal->user_id)
                <a href="{{ route('appeals.create') }}" class="text-orange-400 hover:text-orange-300">
                    Submit New Appeal
                </a>
            @endif
        </div>
    </div>
</div>

<script>
function submitForm(button, status) {
    if (status === 'approved' && !confirm('Are you sure you want to approve this appeal and unban the user?')) {
        return;
    } else if (status === 'denied' && !confirm('Are you sure you want to deny this appeal?')) {
        return;
    }
    
    const form = button.closest('form');
    form.status.value = status;
    form.submit();
}
</script>
@endsection

