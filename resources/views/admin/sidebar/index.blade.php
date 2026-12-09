@extends('admin.layouts.app')

@section('content')
    
<div class="bg-zinc-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h1 class="text-2xl font-bold text-white mb-6">Sidebar Manager</h1>

        @if(session('status'))
            <div class="mb-4 p-3 rounded bg-orange-500/20 border border-orange-500/30 text-orange-300">{{ session('status') }}</div>
        @endif

        <div class="mb-8">
            <a href="{{ route('admin.sidebar.create') }}" class="inline-flex items-center px-4 py-2 rounded bg-orange-500 text-white hover:bg-orange-600">Add Widget</a>
        </div>

        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-zinc-800">
                <thead class="bg-zinc-900/60">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Location</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Title</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Position</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Active</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800">
                    @forelse($widgets as $w)
                        <tr>
                            <td class="px-4 py-3 text-zinc-300">{{ $w->location }}</td>
                            <td class="px-4 py-3 text-zinc-300">{{ $w->type }}</td>
                            <td class="px-4 py-3 text-zinc-300">{{ $w->title ?? '—' }}</td>
                            <td class="px-4 py-3 text-zinc-300">{{ $w->position }}</td>
                            <td class="px-4 py-3">
                                @if($w->is_active)
                                    <span class="px-2 py-0.5 text-xs rounded bg-orange-500/20 text-orange-300 border border-orange-500/30">Yes</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs rounded bg-zinc-700 text-zinc-200 border border-zinc-600">No</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('admin.sidebar.edit', $w) }}" class="px-3 py-1.5 text-sm rounded bg-zinc-800 hover:bg-zinc-700 text-white">Edit</a>
                                <form action="{{ route('admin.sidebar.destroy', $w) }}" method="POST" class="inline" onsubmit="return confirm('Delete this widget?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="px-3 py-1.5 text-sm rounded bg-rose-600 hover:bg-rose-500 text-white">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-6 text-center text-zinc-400" colspan="6">No widgets configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

