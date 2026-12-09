@extends('admin.layouts.app')

@section('content')
    
    
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h1 class="text-2xl font-bold text-white mb-4">Admin Settings</h1>
            <p class="text-zinc-400 mb-6">Global configuration for {{ config('product.community.name') }}</p>

            <div class="grid sm:grid-cols-2 gap-6">
                <div class="bg-zinc-800/40 border border-zinc-800 rounded-lg p-4">
                    <h2 class="text-white font-semibold mb-2">Site</h2>
                    <p class="text-zinc-400 text-sm">Branding, meta, and general configuration.</p>
                </div>
                <div class="bg-zinc-800/40 border border-zinc-800 rounded-lg p-4">
                    <h2 class="text-white font-semibold mb-2">Forums</h2>
                    <p class="text-zinc-400 text-sm">Defaults for topics, posts, and moderation.</p>
                </div>
            </div>

            <div class="mt-8 bg-zinc-800/40 border border-zinc-800 rounded-lg p-4">
                <h2 class="text-white font-semibold mb-4 flex items-center"><i class="fas fa-id-badge mr-2 text-orange-400"></i> Profile Settings</h2>
                <form method="POST" action="{{ route('admin.settings.membertitle') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
                    @csrf
                    <div>
                        <label class="block text-sm text-zinc-300 mb-1">Posts required to edit Member Title</label>
                        <input type="number" min="0" name="membertitle_posts_required" value="{{ old('membertitle_posts_required', $postsRequired ?? 0) }}"
                               class="w-40 bg-zinc-900 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                    </div>
                    <button class="px-4 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium"><i class="fas fa-save mr-2"></i>Save</button>
                </form>
                <p class="text-xs text-zinc-400 mt-2">Users also need permission <code class="text-orange-400">can_edit_membertitle</code> via Group or individual overrides.</p>
            </div>

            <div class="mt-8 bg-zinc-800/40 border border-zinc-800 rounded-lg p-4">
                <h2 class="text-white font-semibold mb-4 flex items-center"><i class="fas fa-ban mr-2 text-rose-400"></i> Language Filter (Banned Words)</h2>
                <form method="POST" action="{{ route('admin.settings.banned-words') }}" class="space-y-3">
                    @csrf
                    <label class="block text-sm text-zinc-300">Banned words (one per line or comma-separated)</label>
                    <textarea name="banned_words" rows="8" class="w-full bg-zinc-900 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" placeholder="word1, word2, word3
word4
word5">{{ old('banned_words', $bannedWords ?? '') }}</textarea>
                    <p class="text-xs text-zinc-400">Case-insensitive match. Applies to topics, posts, status updates, and private messages.</p>
                    <div class="flex justify-end">
                        <button class="px-4 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium"><i class="fas fa-save mr-2"></i>Save Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

