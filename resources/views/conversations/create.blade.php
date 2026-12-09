@extends('layouts.app')

@section('title', 'New Message - ' . config('product.community.name'))
@section('description', 'Send a private message to another member of the ' . config('product.community.name') . ' community.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="flex items-center justify-between mb-6 lg:mb-8">
            <div>
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">New Message</h1>
                <p class="text-zinc-400 text-sm sm:text-base mt-1">Send a private message to another member</p>
            </div>

            <a href="{{ route('conversations.index') }}"
               class="inline-flex items-center px-3 sm:px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-md font-medium transition-colors text-sm">
                <span class="material-icons mr-2">arrow_back</span>
                <span class="hidden sm:inline">Back to Messages</span>
                <span class="sm:hidden">Back</span>
            </a>
        </div>

        <!-- Message Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
            <div class="p-4 sm:p-6 border-b border-zinc-800">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <span class="material-icons text-orange-500 mr-2">edit</span>
                    Compose Message
                </h2>
            </div>

            <form action="{{ route('conversations.store') }}" method="POST" class="p-4 sm:p-6" id="create-conversation-form">
                @csrf

                <!-- Recipient -->
                <div class="mb-6">
                    <label for="recipient_id" class="block text-sm font-medium text-zinc-300 mb-2">
                        To <span class="text-orange-400">*</span>
                    </label>
                    @if(isset($recipient))
                        <div class="flex items-center space-x-3 p-3 bg-zinc-800 border border-zinc-700 rounded-md">
                            <img src="{{ $recipient->avatar_url }}"
                                 alt="{{ $recipient->name }}"
                                 class="w-8 h-8 rounded-full">
                            <span class="text-white font-medium">{{ $recipient->name }}</span>
                        </div>
                        <input type="hidden" name="recipient_id" value="{{ $recipient->id }}">
                    @else
                        <select name="recipient_id"
                                id="recipient_id"
                                class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('recipient_id') border-red-500 @enderror"
                                required>
                            <option value="">Select a member...</option>
                            @foreach(\App\Models\User::where('id', '!=', auth()->id())->orderBy('name')->get() as $user)
                                <option value="{{ $user->id }}" {{ old('recipient_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @error('recipient_id')
                        <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Subject -->
                <div class="mb-6">
                    <label for="subject" class="block text-sm font-medium text-zinc-300 mb-2">
                        Subject <span class="text-orange-400">*</span>
                    </label>
                    <input type="text"
                           id="subject"
                           name="subject"
                           value="{{ old('subject') }}"
                           class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('subject') border-red-500 @enderror"
                           placeholder="Enter message subject"
                           required>
                    @error('subject')
                        <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Message Content -->
                <div class="mb-6">
                    <label for="content" class="block text-sm font-medium text-zinc-300 mb-2">
                        Message <span class="text-orange-400">*</span>
                    </label>
                    <x-bbcode.toolbar :for="'content'" />
                    <textarea id="content"
                              name="content"
                              rows="8"
                              class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('content') border-red-500 @enderror"
                              placeholder="Type your message here..."
                              required>{{ old('content') }}</textarea>
                    @error('content')
                        <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                    @enderror
                    <div id="conv-preview" class="mt-4 bg-zinc-800 border border-zinc-700 rounded-lg p-4 text-sm overflow-x-auto">
                        <div class="text-zinc-400 mb-2 font-semibold flex items-center"><i class="material-icons !text-base mr-2">visibility</i>Live Preview</div>
                        <div id="conv-preview-content" class="prose prose-invert max-w-none text-zinc-200"></div>
                    </div>

                    <div class="flex items-center justify-between mt-2">
                        <p class="text-zinc-400 text-xs">
                            <i class="material-icons !text-base mr-1">info</i>
                            Keep messages respectful and private.
                        </p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                    <button type="submit"
                            class="inline-flex items-center justify-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-md font-medium transition-colors">
                        <i class="material-icons !text-base mr-2">send</i>
                        Send Message
                    </button>

                    <a href="{{ route('conversations.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-md font-medium transition-colors">
                        <i class="material-icons !text-base mr-2">close</i>
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Tips -->
        <div class="mt-6 lg:mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-4 sm:p-6">
            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                <i class="material-icons !text-base text-yellow-500 mr-2">lightbulb</i>
                Messaging Tips
            </h3>
            <ul class="space-y-2 text-zinc-300 text-sm">
                <li class="flex items-start">
                    <i class="material-icons !text-xs text-green-500 mr-2 mt-0.5">check</i>
                    Be respectful and courteous in your messages
                </li>
                <li class="flex items-start">
                    <i class="material-icons !text-xs text-green-500 mr-2 mt-0.5">check</i>
                    Use clear and descriptive subjects for better organization
                </li>
                <li class="flex items-start">
                    <i class="material-icons !text-xs text-green-500 mr-2 mt-0.5">check</i>
                    Messages are private between you and the recipient
                </li>
                <li class="flex items-start">
                    <i class="material-icons !text-xs text-yellow-500 mr-2 mt-0.5">warning</i>
                    Report inappropriate messages to administrators
                </li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Simple form handling for conversation creation + BBCode live preview
document.addEventListener('DOMContentLoaded', function() {
    const createConversationForm = document.getElementById('create-conversation-form');
    if (createConversationForm) {
        createConversationForm.addEventListener('submit', function(e) {
            const content = document.getElementById('content').value.trim();
            const subject = document.getElementById('subject').value.trim();
            if (!subject) { e.preventDefault(); alert('Please enter a subject for your message.'); return false; }
            if (!content) { e.preventDefault(); alert('Please enter some content for your message.'); return false; }
        });
    }

    // BBCode live preview (debounced)
    const textarea = document.getElementById('content');
    const previewContainer = document.getElementById('conv-preview-content');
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
    // Mentions dropdown (attach for authenticated users; server enforces permission)
    try{
        const canMention = {{ auth()->check() ? 'true' : 'false' }};
        if (typeof attachMentionAutocomplete === 'function') {
            attachMentionAutocomplete('content', { canMention });
        }
    }catch(e){}
});

</script>
@endpush
@endsection