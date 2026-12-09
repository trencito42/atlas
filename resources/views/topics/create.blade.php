@extends('layouts.app')

@section('title', 'Create New Topic - ' . $forum->name . ' - ' . config('product.community.name'))
@section('description', 'Create a new topic in ' . $forum->name . ' forum on ' . config('product.community.name') . '.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
            <!-- Header -->
            <div class="px-4 sm:px-6 py-4 border-b border-zinc-800">
                <h1 class="text-xl sm:text-2xl font-bold text-white flex items-center">
                    <i class="material-icons text-orange-500 mr-2 align-middle">add</i>
                    Create New Topic
                </h1>
                <p class="text-zinc-400 text-sm sm:text-base mt-1">
                    Start a new discussion in <span class="text-orange-400">{{ $forum->name }}</span>
                </p>
            </div>

            <div class="p-4 sm:p-6">
                <form method="POST" action="{{ route('topics.store') }}" class="space-y-6" id="create-topic-form" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="forum_id" value="{{ $forum->id }}">

                    <!-- Topic Title -->
                    <div>
                        <label for="title" class="block text-sm font-medium text-zinc-300 mb-2">
                            <i class="material-icons mr-1 align-middle">title</i>Topic Title
                        </label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent text-sm sm:text-base"
                               placeholder="Enter a descriptive title for your topic..." required>
                        <div id="similar-topics" class="mt-3 hidden bg-zinc-800/60 border border-zinc-700 rounded-lg p-3 text-xs">
                            <div class="text-zinc-400 font-semibold mb-2 flex items-center"><i class="material-icons !text-base mr-1">travel_explore</i>Similar Topics</div>
                            <ul id="similar-topics-list" class="space-y-1"></ul>
                        </div>
                        @error('title')
                            <p class="text-orange-400 text-sm mt-2 flex items-center">
                                <i class="material-icons mr-1 align-middle">warning</i>{{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Topic Content -->
                    <div>
                        <label for="content" class="block text-sm font-medium text-zinc-300 mb-2">
                            <i class="material-icons mr-1 align-middle">notes</i>Content
                        </label>
                        <x-bbcode.toolbar :for="'content'" />
                        <textarea name="content" id="content" rows="12"
                                  class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-y text-sm sm:text-base"
                                  required placeholder="Write your post content here... Share your thoughts, ask questions, or start a discussion.">{{ old('content') }}</textarea>
                        <x-draft-autosave :key="'topic:create:forum:' . $forum->id" selector="#content" />
                        @error('content')
                            <p class="text-orange-400 text-sm mt-2 flex items-center">
                                <i class="material-icons mr-1 align-middle">warning</i>{{ $message }}
                            </p>
                        @enderror
                        <div id="topic-preview" class="mt-4 bg-zinc-800 border border-zinc-700 rounded-lg p-4 text-sm overflow-x-auto">
                            <div class="text-zinc-400 mb-2 font-semibold flex items-center"><i class="material-icons mr-2 align-middle">visibility</i>Live Preview</div>
                            <div id="topic-preview-content" class="prose prose-invert max-w-none text-zinc-200"></div>
                        </div>

                        <div class="flex items-center justify-between mt-2">
                            <p class="text-zinc-400 text-xs flex items-center">
                                <i class="material-icons mr-1 align-middle">info</i>
                                Be respectful and follow community guidelines.
                            </p>
                        </div>
                    </div>

                    <!-- Attachment Upload -->
                    @if(auth()->user() && auth()->user()->canUploadAttachments())
                        <div>
                            <label for="attachments" class="block text-sm font-medium text-zinc-300 mb-2">
                                <i class="material-icons mr-1 align-middle">attach_file</i>Attachments
                            </label>
                            <x-attachments :attachments="null" :editable="true" />
                        </div>
                    @endif

                    @can('moderate', $forum)
                        <!-- Moderation Options -->
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                            <h3 class="text-base font-semibold text-white mb-4 flex items-center">
                                <i class="material-icons text-yellow-500 mr-2 align-middle">shield</i>
                                Moderation Options
                            </h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <label class="flex items-center cursor-pointer group">
                                    <input type="checkbox" name="is_sticky" value="1" class="sr-only">
                                    <div class="w-5 h-5 bg-zinc-700 border border-zinc-600 rounded group-hover:border-yellow-500 transition-colors flex items-center justify-center">
                                        <i class="material-icons text-yellow-500 opacity-0 transition-opacity align-middle">check</i>
                                    </div>
                                    <span class="ml-2 text-zinc-300 text-sm">Pin Topic (Sticky)</span>
                                </label>

                                <label class="flex items-center cursor-pointer group">
                                    <input type="checkbox" name="is_locked" value="1" class="sr-only">
                                    <div class="w-5 h-5 bg-zinc-700 border border-zinc-600 rounded group-hover:border-yellow-500 transition-colors flex items-center justify-center">
                                        <i class="material-icons text-yellow-500 opacity-0 transition-opacity align-middle">check</i>
                                    </div>
                                    <span class="ml-2 text-zinc-300 text-sm">Lock Topic</span>
                                </label>

                                <label class="flex items-center cursor-pointer group">
                                    <input type="checkbox" name="is_important" value="1" class="sr-only">
                                    <div class="w-5 h-5 bg-zinc-700 border border-zinc-600 rounded group-hover:border-yellow-500 transition-colors flex items-center justify-center">
                                        <i class="material-icons text-yellow-500 opacity-0 transition-opacity align-middle">check</i>
                                    </div>
                                    <span class="ml-2 text-zinc-300 text-sm">Mark as Important</span>
                                </label>
                            </div>

                            <p class="text-zinc-500 text-xs mt-3 flex items-center">
                                <i class="material-icons mr-1 align-middle">info</i>
                                These options are only visible to moderators and administrators.
                            </p>
                        </div>
                    @endcan

                    <!-- Submit Button -->
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                        <div class="flex items-center text-xs sm:text-sm text-zinc-400">
                            <i class="material-icons mr-1 align-middle">schedule</i>
                            <span>You can edit your post within 24 hours of posting</span>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            <a href="{{ route('forums.show', $forum) }}"
                               class="inline-flex items-center justify-center px-4 py-2 border border-zinc-600 text-zinc-300 rounded-lg hover:bg-zinc-800 transition-colors text-sm font-medium">
                                <i class="material-icons mr-2 align-middle">arrow_back</i>Cancel
                            </a>
                            <button type="submit"
                                    class="inline-flex items-center justify-center px-6 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors text-sm">
                                <i class="material-icons mr-2 align-middle">add</i>Create Topic
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Enhanced checkbox functionality + BBCode live preview
document.addEventListener('DOMContentLoaded', function() {
    // Checkbox visuals
    const checkboxLabels = document.querySelectorAll('label.group input[type="checkbox"]');
    checkboxLabels.forEach(function(checkbox) {
        const label = checkbox.closest('label');
        const icon = label.querySelector('i');
        checkbox.addEventListener('change', function() {
            if (this.checked) { icon.classList.add('opacity-100'); icon.classList.remove('opacity-0'); }
            else { icon.classList.add('opacity-0'); icon.classList.remove('opacity-100'); }
        });
    });

    // BBCode live preview (debounced)
    const textarea = document.getElementById('content');
    const previewContainer = document.getElementById('topic-preview-content');
    let bbTimeout;
    async function updatePreview() {
        const content = textarea.value;
        try {
            const res = await fetch("{{ route('bbcode.preview') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                },
                body: JSON.stringify({ content })
            });
            if (res.ok) { const data = await res.json(); previewContainer.innerHTML = data.html || ''; }
        } catch (e) { /* ignore preview errors */ }
    }
    if (textarea && previewContainer) {
        textarea.addEventListener('input', () => { clearTimeout(bbTimeout); bbTimeout = setTimeout(updatePreview, 250); });
        updatePreview();
    }

    // Mentions dropdown (if permitted)
    try{
        const canMention = {{ auth()->check() ? ((auth()->user()->hasGroupPermission('can_mention_users') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Moderator') || auth()->user()->hasRole('Member')) ? 'true' : 'false') : 'false' }};
        if (typeof attachMentionAutocomplete === 'function') {
            attachMentionAutocomplete('content', { canMention });
        }
    }catch(e){}
    // Similar topics + mention logic only; draft autosave handled by component
    const titleInput = document.getElementById('title');
    titleInput.addEventListener('input', ()=>{ debounceSimilar(); });

    // Similar topics fetch (debounced)
    let similarTimeout;
    function debounceSimilar(){ clearTimeout(similarTimeout); similarTimeout=setTimeout(fetchSimilar,400); }
    async function fetchSimilar(){
        const q = titleInput.value.trim();
        if(q.length < 3){ document.getElementById('similar-topics').classList.add('hidden'); return; }
        try {
            const res = await fetch("{{ route('topics.similar') }}?title="+encodeURIComponent(q));
            if(!res.ok) return; const json = await res.json();
            const box = document.getElementById('similar-topics'); const list = document.getElementById('similar-topics-list');
            list.innerHTML='';
            (json.data||[]).forEach(t=>{
                const li=document.createElement('li');
                li.innerHTML = `<a class="text-orange-400 hover:text-orange-300" href="${t.url}">${t.title}</a> <span class="text-zinc-500">(${t.age})</span>`;
                list.appendChild(li);
            });
            if((json.data||[]).length){ box.classList.remove('hidden'); } else { box.classList.add('hidden'); }
        } catch(e){}
    }
});

</script>
@endpush
@endsection