@extends('admin.layouts.app')
@section('title','Create Cosmetic')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">New Cosmetic</h1>
        <a href="{{ route('admin.cosmetics.index') }}" class="text-orange-400 text-sm hover:text-orange-300">← Back to list</a>
    </div>
    @if($errors->any())
        <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc ml-4">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.cosmetics.store') }}" enctype="multipart/form-data" class="space-y-8">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Name</label>
                <input name="name" value="{{ old('name') }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Type</label>
                <select name="type" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white">
                    <option value="avatar_frame" @selected(old('type')==='avatar_frame')>Avatar Frame</option>
                    <option value="profile_background" @selected(old('type')==='profile_background')>Profile Background</option>
                    <option value="badge_frame" @selected(old('type')==='badge_frame')>Badge Frame</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Slug (optional)</label>
                <input name="slug" value="{{ old('slug') }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Rarity</label>
                <select name="rarity" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white">
                    @foreach(['common','rare','epic','legendary'] as $r)
                        <option value="{{ $r }}" @selected(old('rarity')===$r)>{{ ucfirst($r) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Price</label>
                <input type="number" name="price" value="{{ old('price',0) }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_active" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500" @checked(old('is_active',true)) />
                <span class="text-sm text-zinc-300">Active</span>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-zinc-300 mb-2">Image (optional)</label>
                <input type="file" name="image" accept="image/*" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white"/>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-zinc-300 mb-2">Data JSON (style, class, gradient, etc.)</label>
                <textarea name="data_json" rows="6" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white font-mono text-xs" placeholder='{"style":"border:2px solid #10b981;border-radius:12px;"}'>{{ old('data_json') }}</textarea>
                <p class="text-xs text-zinc-500 mt-2">Provide arbitrary key/value pairs (will be stored as JSON). Examples: style, class, gradient, image.</p>
            </div>
        </div>
        <div class="flex justify-end">
            <button class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-semibold">Create Cosmetic</button>
        </div>
    </form>
</div>
@endsection