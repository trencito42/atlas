@extends('admin.layouts.app')
@section('title','Edit Cosmetic')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="mb-8 flex items-start justify-between">
        <div>
            <h1 class="text-3xl font-bold text-white mb-2">Edit Cosmetic</h1>
            <a href="{{ route('admin.cosmetics.index') }}" class="text-orange-400 text-sm hover:text-orange-300">← Back to list</a>
        </div>
        <form method="POST" action="{{ route('admin.cosmetics.destroy',$cosmetic) }}" onsubmit="return confirm('Delete this cosmetic?');">
            @csrf
            @method('DELETE')
            <button class="text-red-400 text-sm hover:text-red-300">Delete</button>
        </form>
    </div>
    @if(session('status'))
        <div class="mb-6 bg-orange-500/10 border border-orange-500/30 text-orange-300 px-4 py-3 rounded-xl text-sm">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc ml-4">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.cosmetics.update',$cosmetic) }}" enctype="multipart/form-data" class="space-y-8">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Name</label>
                <input name="name" value="{{ old('name',$cosmetic->name) }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Type</label>
                <select name="type" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white">
                    @foreach(['avatar_frame'=>'Avatar Frame','profile_background'=>'Profile Background','badge_frame'=>'Badge Frame'] as $val=>$label)
                        <option value="{{ $val }}" @selected(old('type',$cosmetic->type)===$val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Slug (optional)</label>
                <input name="slug" value="{{ old('slug',$cosmetic->slug) }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Rarity</label>
                <select name="rarity" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white">
                    @foreach(['common','rare','epic','legendary'] as $r)
                        <option value="{{ $r }}" @selected(old('rarity',$cosmetic->rarity)===$r)>{{ ucfirst($r) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Price</label>
                <input type="number" name="price" value="{{ old('price',$cosmetic->price) }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_active" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500" @checked(old('is_active',$cosmetic->is_active)) />
                <span class="text-sm text-zinc-300">Active</span>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-zinc-300 mb-2">Replace Image (optional)</label>
                <input type="file" name="image" accept="image/*" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
                @if($cosmetic->image_path)
                    <p class="text-xs text-zinc-500 mt-2">Current: <span class="text-zinc-300">{{ $cosmetic->image_path }}</span></p>
                @endif
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-zinc-300 mb-2">Data JSON</label>
                <textarea name="data_json" rows="6" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white font-mono text-xs">{{ old('data_json', json_encode($cosmetic->data ?? [], JSON_PRETTY_PRINT)) }}</textarea>
                <p class="text-xs text-zinc-500 mt-2">Provide arbitrary key/value pairs (will be stored as JSON). Examples: style, class, gradient, image.</p>
            </div>
        </div>
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div>
                    <div class="text-xs uppercase tracking-wide text-zinc-500 mb-1">Preview</div>
                    <div class="w-24 h-24 rounded-xl bg-zinc-900 flex items-center justify-center overflow-hidden relative">
                        <img src="{{ asset('images/default-avatar.png') }}" class="w-16 h-16 rounded-lg object-cover"/>
                        @if($cosmetic->type==='avatar_frame' && !empty($cosmetic->data['style']))
                            <div style="{{ $cosmetic->data['style'] }}" class="absolute inset-0 pointer-events-none"></div>
                        @endif
                    </div>
                </div>
            </div>
            <button class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-semibold">Save Changes</button>
        </div>
    </form>
</div>
@endsection