@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 mb-8">
            <div class="line-clamp-3 break-words gap-4 grid">
                <div class="flex items-center gap-4">
                    <a href="{{ route('conversations.index') }}"
                       class="p-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 rounded-xl transition-all duration-200">
                        <span class="material-icons">arrow_back</span>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold line-clamp-3 break-words">{{ $conversation->subject }}</h1>
                        <div class="flex items-center gap-2 text-sm text-zinc-400">
                            <span>Participants:</span>
                            @php
                                $activeCount = $conversation->participants->count();
                                $all = $conversation->participantsAll;
                                $isOwner = $conversation->created_by === auth()->id() || auth()->user()->hasRole('Admin');
                            @endphp
                            @foreach($all as $participant)
                                <div class="flex items-center gap-1">
                                    <img src="{{ $participant->avatar_url }}" alt="{{ $participant->name }}" class="w-5 h-5 rounded border border-zinc-600">
                                    <x-user-link :user="$participant" class="hover:underline font-medium" />
                                    @if($participant->pivot && $participant->pivot->left_at)
                                        <span class="ml-1 text-amber-400 text-xs uppercase tracking-wide">(left)</span>
                                    @elseif($isOwner && $participant->id !== auth()->id())
                                        <form method="POST" action="{{ route('conversations.participants.remove', [$conversation, $participant]) }}" 
                                              class="inline-block" onsubmit="return confirm('Remove {{ $participant->name }} from the conversation?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ml-1 text-red-400 hover:text-red-300 transition-all" title="Remove from conversation">
                                                <span class="material-icons text-sm">person_remove</span>
                                            </button>
                                        </form>
                                    @endif
                                    @if(!$loop->last)<span class="text-zinc-600">,</span>@endif
                                </div>
                            @endforeach
                            @if($activeCount <= 1)
                                <span class="ml-2 text-amber-400">You are the only participant</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @php
                        $me = auth()->user();
                        $mePivot = $conversation->participantsAll()->where('users.id', $me->id)->first()?->pivot;
                        $isOwner = $conversation->created_by === auth()->id() || auth()->user()->hasRole('Admin');
                        $canAddParticipants = auth()->user()->hasGroupPermission('pm_add_participants');
                    @endphp
                    
                    @if($canAddParticipants && (!$mePivot || !$mePivot->left_at))
                        <button type="button" onclick="document.getElementById('addParticipantModal').classList.remove('hidden'); document.body.classList.add('overflow-hidden');" 
                            class="bg-orange-600/20 text-orange-300 hover:bg-orange-600/30 border border-orange-600/30 px-3 py-2  rounded-xl text-sm">
                            <span class="material-icons mr-1">person_add</span>Add Participant
                        </button>
                    @endif
                    
                    @if(!$mePivot || !$mePivot->left_at)
                        <form method="POST" action="{{ route('conversations.leave', $conversation) }}" onsubmit="return confirm('Leave this conversation?');">
                            @csrf
                            <button class="px-3 py-2 bg-zinc-600/20 text-zinc-300 hover:bg-zinc-600/30 border border-zinc-600/30 rounded-xl text-sm">
                                <span class="material-icons mr-1">logout</span>Leave
                            </button>
                        </form>
                    @endif
                    
                    @if($isOwner)
                        <form method="POST" action="{{ route('conversations.destroy', $conversation) }}" onsubmit="return confirm('Delete this conversation for everyone?');">
                            @csrf
                            @method('DELETE')
                            <button class="px-3 py-2 bg-red-600/20 text-red-300 hover:bg-red-600/30 border border-red-600/30 rounded-xl text-sm">
                                <span class="material-icons mr-1">delete</span>Delete
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Messages Container -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl mb-8">
            <div class="p-6 border-b border-zinc-800">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <span class="material-icons text-orange-400 mr-2">forum</span>
                    Conversation
                </h2>
            </div>
            <div class="max-h-96 overflow-y-auto p-6 space-y-6 ec-scrollbar">
                @foreach($conversation->messages as $message)
                    @if($message->is_system)
                        <div id="message-{{ $message->id }}" class="flex justify-center">
                            <div class="max-w-lg bg-zinc-800/30 text-zinc-500 rounded-xl px-4 py-2 shadow text-sm italic text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <span class="material-icons text-zinc-500 text-sm">info</span>
                                    <div>
                                        {{ $message->user->name }} 
                                        @if(View::exists('components.bbcode.render'))
                                            <x-bbcode.render :content="$message->content" />
                                        @else
                                            {!! app(\App\Services\BbcodeService::class)->parse($message->content) !!}
                                        @endif
                                        <span class="text-xs ml-2">{{ $message->created_at->format('M j, g:i A') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div id="message-{{ $message->id }}" class="flex {{ $message->user_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-lg {{ $message->user_id === auth()->id() ? 'bg-orange-500' : 'bg-zinc-800/70' }} rounded-2xl p-4 shadow-lg">
                                <!-- Message Header -->
                                <div class="flex items-center gap-3 mb-3">
                                    <img src="{{ $message->user->avatar_url }}" alt="{{ $message->user->name }}"
                                         class="w-8 h-8 rounded-xl border border-zinc-600">
                                    <div>
                                        <div class="text-sm font-medium {{ $message->user_id === auth()->id() ? 'text-white' : 'text-orange-400' }}">
                                            {{ $message->user->name }}
                                        </div>
                                        <div class="text-xs {{ $message->user_id === auth()->id() ? 'text-orange-100' : 'text-zinc-400' }}">
                                            {{ $message->created_at->format('M j, g:i A') }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Message Content -->
                                <div class="{{ $message->user_id === auth()->id() ? 'text-white' : 'text-zinc-200' }} text-sm leading-relaxed">
                                    @if(View::exists('components.bbcode.render'))
                                        <x-bbcode.render :content="$message->content" />
                                    @else
                                        {!! app(\App\Services\BbcodeService::class)->parse($message->content) !!}
                                    @endif
                                </div>

                                <!-- Message Attachments -->
                                @if($message->attachments->count() > 0)
                                    <div class="mt-3">
                                        <x-attachments :attachments="$message->attachments" />
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- Reply Form -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl overflow-hidden">
            <div class="p-6 border-b border-zinc-800">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <span class="material-icons text-orange-400 mr-2">reply</span>
                    Reply to Conversation
                </h3>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('conversations.reply', $conversation) }}" enctype="multipart/form-data">
                    @csrf

                    <!-- BBCode Toolbar -->
                    @if(View::exists('components.bbcode.toolbar'))
                        <x-bbcode.toolbar :for="'message-content'" />
                    @endif

                    <div class="mb-6">
                        <textarea name="content" id="message-content" rows="6" required
                                  class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all resize-none"
                                  placeholder="Type your message...">{{ old('content') }}</textarea>
                    </div>

                    <!-- Attachment Upload -->
                    @if(auth()->user() && auth()->user()->canUploadAttachments())
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-zinc-300 mb-2">
                                <span class="material-icons mr-1 text-xs">attach_file</span>
                                Attachments
                            </label>
                            <x-attachments :attachments="null" :editable="true" />
                        </div>
                    @endif

                    <div class="flex justify-between items-center">
                        <div class="text-sm text-zinc-400">
                            <span class="material-icons mr-1">info</span>
                            You can use BBCode formatting in your message
                        </div>
                        <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
                            <span class="material-icons mr-2">send</span>Send Reply
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Participant Modal -->
    <div id="addParticipantModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title"
         x-data="userSearch({
            participantIds: {{ json_encode($conversation->participantsAll->pluck('id')) }},
            csrfToken: '{{ csrf_token() }}',
            addUrl: '{{ route('conversations.participants.add', $conversation) }}'
         })"
         @open-participant-modal.window="openModal()">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-black bg-opacity-75 transition-opacity" @click="closeModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-zinc-900 border border-zinc-700 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-orange-400 mr-2">person_add</span>
                        Add Participant
                    </h3>
                    <button @click="closeModal()" class="text-zinc-400 hover:text-white">
                        <span class="material-icons">close</span>
                    </button>
                </div>
                
                <form @submit.prevent="addParticipant()">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-zinc-300 mb-1">Search for a user</label>
                        <div class="relative">
                            <input type="text" 
                                   x-model="searchTerm" 
                                   x-on:input="searchUsers()" 
                                   x-on:keydown.escape="closeSearchResults()"
                                   x-on:click="searchTerm && searchUsers()" 
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                   placeholder="Start typing a username..." 
                                   autocomplete="off">
                                   
                            <div class="absolute right-3 top-3 text-zinc-400" x-show="isSearching">
                                <span class="material-icons animate-spin">refresh</span>
                            </div>
                            
                            <!-- Search results dropdown -->
                            <div class="absolute z-50 w-full mt-1 bg-zinc-800 border border-zinc-700 rounded-xl shadow-lg max-h-60 overflow-y-auto" 
                                x-show="showSearchResults" 
                                @click.outside="closeSearchResults()"
                                style="display: none;">
                                <template x-if="searchResults.length > 0">
                                    <ul class="py-1">
                                        <template x-for="user in searchResults" :key="user.id">
                                            <li class="p-3 hover:bg-zinc-700 cursor-pointer flex items-center gap-3"
                                                @click="selectUser(user)">
                                                <img :src="user.avatar || '/avatar/' + user.name" :alt="user.name" class="w-8 h-8 rounded">
                                                <div>
                                                    <div class="font-medium text-white" x-text="user.name"></div>
                                                </div>
                                            </li>
                                        </template>
                                    </ul>
                                </template>
                                <template x-if="searchResults.length === 0 && searchTerm.length >= 2 && !isSearching">
                                    <div class="p-3 text-center text-zinc-400">No users found</div>
                                </template>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Error message -->
                    <div class="mb-4 p-3 bg-red-900/30 text-red-300 border border-red-900 rounded-xl" x-show="errorMessage" style="display: none;">
                        <div class="flex items-center gap-2">
                            <span class="material-icons text-red-400">error</span>
                            <span x-text="errorMessage"></span>
                        </div>
                    </div>
                    
                    <!-- Success message -->
                    <div class="mb-4 p-3 bg-orange-900/30 text-orange-300 border border-orange-900 rounded-xl" x-show="successMessage" style="display: none;">
                        <div class="flex items-center gap-2">
                            <span class="material-icons text-orange-400">check_circle</span>
                            <span x-text="successMessage"></span>
                        </div>
                    </div>
                    
                    <!-- Selected user preview -->
                    <div class="mb-4 p-3 bg-zinc-800 rounded-xl flex items-center gap-3" x-show="selectedUser" style="display: none;">
                        <img :src="selectedUser?.avatar || '/avatar/' + selectedUser?.name" :alt="selectedUser?.name" class="w-10 h-10 rounded">
                        <div>
                            <div class="font-medium text-white" x-text="selectedUser?.name"></div>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="closeModal()" 
                                class="px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-xl">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl flex items-center"
                                :class="{ 'opacity-50 cursor-not-allowed': !selectedUser, 'cursor-pointer': selectedUser }"
                                :disabled="!selectedUser || isSubmitting">
                            <template x-if="isSubmitting">
                                <span class="material-icons animate-spin mr-1">refresh</span>
                            </template>
                            <template x-if="!isSubmitting">
                                <span class="material-icons mr-1">person_add</span>
                            </template>
                            <span x-text="isSubmitting ? 'Adding...' : 'Add to Conversation'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
    try{
        const canMention = {{ auth()->check() ? 'true' : 'false' }};
        if (typeof attachMentionAutocomplete === 'function') {
            attachMentionAutocomplete('message-content', { canMention });
        }
    }catch(e){}
});

// User search component with Alpine.js
function userSearch(config) {
    return {
        searchTerm: '',
        selectedUser: null,
        searchResults: [],
        showSearchResults: false,
        isSearching: false,
        isSubmitting: false,
        errorMessage: '',
        successMessage: '',
        participantIds: config.participantIds || [],
        csrfToken: config.csrfToken || '',
        addUrl: config.addUrl || '',
        searchTimeout: null,
        
        // Initialize the component
        init() {
            this.$watch('searchTerm', () => {
                if (this.searchTerm.length < 2) {
                    this.searchResults = [];
                    this.showSearchResults = false;
                    return;
                }
                
                // Debounce search to prevent too many requests
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => {
                    this.searchUsers();
                }, 300);
            });
        },
        
        // Search for users
        searchUsers() {
            if (!this.searchTerm || this.searchTerm.length < 2) {
                this.searchResults = [];
                this.showSearchResults = false;
                return;
            }
            
            this.isSearching = true;
            this.showSearchResults = true;
            this.errorMessage = '';
            
            const url = `/api/users/search?q=${encodeURIComponent(this.searchTerm)}`;
            
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Search failed with status: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                // Filter out current participants
                this.searchResults = data.filter(user => !this.participantIds.includes(user.id));
                this.isSearching = false;
                
                // Show 'no results' state when appropriate
                this.showSearchResults = true;
            })
            .catch(error => {
                console.error('Error searching users:', error);
                this.errorMessage = 'Failed to search users. Please try again.';
                this.isSearching = false;
                this.searchResults = [];
            });
        },
        
        // Select a user from search results
        selectUser(user) {
            this.selectedUser = user;
            this.searchTerm = user.name;
            this.showSearchResults = false;
        },
        
        // Close search results dropdown
        closeSearchResults() {
            this.showSearchResults = false;
        },
        
        // Reset the form
        resetForm() {
            this.searchTerm = '';
            this.selectedUser = null;
            this.searchResults = [];
            this.errorMessage = '';
            this.successMessage = '';
        },
        
        // Open the modal
        openModal() {
            document.getElementById('addParticipantModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        },
        
        // Close the modal
        closeModal() {
            document.getElementById('addParticipantModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            this.resetForm();
        },
        
        // Add participant to conversation
        addParticipant() {
            if (!this.selectedUser) {
                this.errorMessage = 'Please select a user to add';
                return;
            }
            
            this.isSubmitting = true;
            this.errorMessage = '';
            this.successMessage = '';
            
            const formData = new FormData();
            formData.append('user_id', this.selectedUser.id);
            
            fetch(this.addUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                return response.json().then(data => {
                    if (!response.ok) {
                        throw new Error(data.error || 'Failed to add participant');
                    }
                    return data;
                });
            })
            .then(data => {
                this.successMessage = `Added ${this.selectedUser.name} to the conversation`;
                // Reload after a short delay to show the success message
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            })
            .catch(error => {
                console.error('Error adding participant:', error);
                this.errorMessage = error.message || 'An error occurred. Please try again.';
            })
            .finally(() => {
                this.isSubmitting = false;
            });
        }
    };
}
</script>
@endpush

<!-- Add Participant Modal -->
<div id="addParticipantModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title"
     x-data="userSearch({
        participantIds: {{ json_encode($conversation->participantsAll->pluck('id')) }},
        csrfToken: '{{ csrf_token() }}',
        addUrl: '{{ route('conversations.participants.add', $conversation) }}'
     })"
     @open-participant-modal.window="openModal()">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-black bg-opacity-75 transition-opacity" @click="closeModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-zinc-900 border border-zinc-700 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-orange-400 mr-2">person_add</span>
                        Add Participant
                    </h3>
                    <button @click="closeModal()" class="text-zinc-400 hover:text-white">
                        <span class="material-icons">close</span>
                    </button>
                </div>
                
                <form @submit.prevent="addParticipant()">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-zinc-300 mb-1">Search for a user</label>
                        <div class="relative">
                            <input type="text" 
                                   x-model="searchTerm" 
                                   x-on:input="searchUsers()" 
                                   x-on:keydown.escape="closeSearchResults()"
                                   x-on:click="searchTerm && searchUsers()" 
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                   placeholder="Start typing a username..." 
                                   autocomplete="off">
                                   
                            <div class="absolute right-3 top-3 text-zinc-400" x-show="isSearching">
                                <span class="material-icons animate-spin">refresh</span>
                            </div>
                            
                            <!-- Search results dropdown -->
                            <div class="absolute z-50 w-full mt-1 bg-zinc-800 border border-zinc-700 rounded-xl shadow-lg max-h-60 overflow-y-auto" 
                                x-show="showSearchResults" 
                                @click.outside="closeSearchResults()"
                                style="display: none;">
                                <template x-if="searchResults.length > 0">
                                    <ul class="py-1">
                                        <template x-for="user in searchResults" :key="user.id">
                                            <li class="p-3 hover:bg-zinc-700 cursor-pointer flex items-center gap-3"
                                                @click="selectUser(user)">
                                                <img :src="user.avatar || '/avatar/' + user.name" :alt="user.name" class="w-8 h-8 rounded">
                                                <div>
                                                    <div class="font-medium text-white" x-text="user.name"></div>
                                                </div>
                                            </li>
                                        </template>
                                    </ul>
                                </template>
                                <template x-if="searchResults.length === 0 && searchTerm.length >= 2 && !isSearching">
                                    <div class="p-3 text-center text-zinc-400">No users found</div>
                                </template>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Error message -->
                    <div class="mb-4 p-3 bg-red-900/30 text-red-300 border border-red-900 rounded-xl" x-show="errorMessage" style="display: none;">
                        <div class="flex items-center gap-2">
                            <span class="material-icons text-red-400">error</span>
                            <span x-text="errorMessage"></span>
                        </div>
                    </div>
                    
                    <!-- Success message -->
                    <div class="mb-4 p-3 bg-orange-900/30 text-orange-300 border border-orange-900 rounded-xl" x-show="successMessage" style="display: none;">
                        <div class="flex items-center gap-2">
                            <span class="material-icons text-orange-400">check_circle</span>
                            <span x-text="successMessage"></span>
                        </div>
                    </div>
                    
                    <!-- Selected user preview -->
                    <div class="mb-4 p-3 bg-zinc-800 rounded-xl flex items-center gap-3" x-show="selectedUser" style="display: none;">
                        <img :src="selectedUser?.avatar || '/avatar/' + selectedUser?.name" :alt="selectedUser?.name" class="w-10 h-10 rounded">
                        <div>
                            <div class="font-medium text-white" x-text="selectedUser?.name"></div>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="closeModal()" 
                                class="px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-xl">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl flex items-center"
                                :class="{ 'opacity-50 cursor-not-allowed': !selectedUser, 'cursor-pointer': selectedUser }"
                                :disabled="!selectedUser || isSubmitting">
                            <template x-if="isSubmitting">
                                <span class="material-icons animate-spin mr-1">refresh</span>
                            </template>
                            <template x-if="!isSubmitting">
                                <span class="material-icons mr-1">person_add</span>
                            </template>
                            <span x-text="isSubmitting ? 'Adding...' : 'Add to Conversation'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- End of conversation view -->
</script>

@endsection
