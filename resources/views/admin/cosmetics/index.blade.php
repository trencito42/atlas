@extends('admin.layouts.app')
@section('title','Cosmetics Management')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-3xl font-bold text-white">Cosmetics</h1>
        <a href="{{ route('admin.cosmetics.create') }}" class="inline-flex items-center px-5 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-colors"><i class="material-icons mr-2 !text-base">add</i>New Cosmetic</a>
    </div>
    @if(session('status'))
        <div class="mb-6 px-4 py-3 rounded-lg bg-orange-600/20 border border-orange-500/30 text-orange-300">{{ session('status') }}</div>
    @endif

    <div class="bg-zinc-900/60 border border-zinc-800 rounded-2xl overflow-hidden">
        <table class="min-w-full divide-y divide-zinc-800 text-sm">
            <thead class="bg-zinc-900/80">
                <tr class="text-zinc-300 text-left">
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium">Rarity</th>
                    <th class="px-4 py-3 font-medium">Price</th>
                    <th class="px-4 py-3 font-medium">Active</th>
                    <th class="px-4 py-3 font-medium">Updated</th>
                    <th class="px-4 py-3 font-medium">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($cosmetics as $c)
                    <tr class="hover:bg-zinc-800/40 transition-colors">
                        <td class="px-4 py-3 flex items-center gap-3">
                            @if($c->image_path)
                                <img src="{{ $c->image_path }}" class="w-8 h-8 rounded object-cover" />
                            @else
                                <span class="w-8 h-8 rounded bg-zinc-700 flex items-center justify-center text-[10px] uppercase tracking-wide text-zinc-400">{{ substr($c->type,0,2) }}</span>
                            @endif
                            <div>
                                <div class="text-white font-medium">{{ $c->name }}</div>
                                <div class="text-[11px] text-zinc-500">{{ $c->slug }}</div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-zinc-300">{{ $c->type }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-medium border {{ match($c->rarity){ 'legendary'=>'border-amber-500/40 bg-amber-500/10 text-amber-400','epic'=>'border-fuchsia-500/40 bg-fuchsia-500/10 text-fuchsia-400','rare'=>'border-sky-500/40 bg-sky-500/10 text-sky-400', default=>'border-zinc-600 bg-zinc-700/30 text-zinc-300'} }}">{{ ucfirst($c->rarity) }}</span>
                        </td>
                        <td class="px-4 py-3 text-zinc-300">{{ $c->price }}</td>
                        <td class="px-4 py-3">
                            @if($c->is_active)
                                <span class="text-orange-400 text-xs font-semibold">Yes</span>
                            @else
                                <span class="text-zinc-500 text-xs">No</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-zinc-400 text-xs">{{ $c->updated_at->diffForHumans() }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.cosmetics.edit',$c) }}" class="px-3 py-1.5 text-xs rounded-lg bg-zinc-700 hover:bg-zinc-600 text-zinc-200">Edit</a>
                                <form method="POST" action="{{ route('admin.cosmetics.destroy',$c) }}" onsubmit="return confirm('Delete this cosmetic?')">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-1.5 text-xs rounded-lg bg-red-500/20 hover:bg-red-500/30 text-red-300">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-zinc-500">No cosmetics found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-4">{{ $cosmetics->links() }}</div>
    </div>
</div>
@endsection