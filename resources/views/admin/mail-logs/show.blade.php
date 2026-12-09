@extends('admin.layouts.app')

@section('title', 'Mail Log Details')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Mail Log Details</h1>
        <div class="flex space-x-3">
            <a href="{{ route('admin.mail-logs.index') }}" 
               class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>Back to Logs
            </a>
            
            @if($mailLog->canBeResent())
            <form method="POST" action="{{ route('admin.mail-logs.resend', $mailLog) }}" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors"
                        onclick="return confirm('Resend this email?')">
                    <i class="fas fa-redo mr-2"></i>Resend Email
                </button>
            </form>
            @endif
        </div>
    </div>

    <!-- Mail Status Card -->
    <div class="bg-white rounded-lg shadow mb-6">
        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900">Email Status</h2>
                @if($mailLog->status === 'sent')
                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                        <i class="fas fa-check-circle mr-1"></i>Sent Successfully
                    </span>
                @elseif(in_array($mailLog->status, ['failed', 'bounced']))
                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                        <i class="fas fa-exclamation-circle mr-1"></i>{{ ucfirst($mailLog->status) }}
                    </span>
                @else
                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                        <i class="fas fa-clock mr-1"></i>{{ ucfirst($mailLog->status) }}
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-sm font-medium text-gray-500 mb-2">Recipient</h3>
                    <p class="text-lg text-gray-900">{{ $mailLog->to_email }}</p>
                </div>
                
                <div>
                    <h3 class="text-sm font-medium text-gray-500 mb-2">Sender</h3>
                    <p class="text-lg text-gray-900">{{ $mailLog->from_email }}</p>
                </div>
                
                <div>
                    <h3 class="text-sm font-medium text-gray-500 mb-2">Created</h3>
                    <p class="text-lg text-gray-900">{{ $mailLog->created_at->format('F j, Y \a\t g:i A') }}</p>
                </div>
                
                <div>
                    <h3 class="text-sm font-medium text-gray-500 mb-2">Sent</h3>
                    <p class="text-lg text-gray-900">
                        {{ $mailLog->sent_at ? $mailLog->sent_at->format('F j, Y \a\t g:i A') : 'Not sent' }}
                    </p>
                </div>
            </div>

            @if($mailLog->error_message)
            <div class="mt-6">
                <h3 class="text-sm font-medium text-gray-500 mb-2">Error Message</h3>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <p class="text-red-800">{{ $mailLog->error_message }}</p>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Email Subject -->
    <div class="bg-white rounded-lg shadow mb-6">
        <div class="p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Subject</h2>
            <p class="text-lg text-gray-900">{{ $mailLog->subject }}</p>
        </div>
    </div>

    <!-- Email Body -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-gray-900">Email Content</h2>
                <div class="flex space-x-2">
                    <button onclick="toggleView('html')" id="html-btn" 
                            class="px-3 py-1 text-sm bg-blue-500 text-white rounded hover:bg-blue-600 transition-colors">
                        HTML View
                    </button>
                    <button onclick="toggleView('raw')" id="raw-btn" 
                            class="px-3 py-1 text-sm bg-gray-300 text-gray-700 rounded hover:bg-gray-400 transition-colors">
                        Raw View
                    </button>
                </div>
            </div>

            <!-- HTML Preview -->
            <div id="html-content" class="border rounded-lg">
                <iframe srcdoc="{{ htmlentities($mailLog->body) }}" 
                        class="w-full h-96 border-0 rounded-lg"></iframe>
            </div>

            <!-- Raw Content -->
            <div id="raw-content" class="hidden">
                <div class="bg-gray-50 border rounded-lg p-4">
                    <pre class="text-sm text-gray-900 whitespace-pre-wrap">{{ $mailLog->body }}</pre>
                </div>
            </div>
        </div>
    </div>

    @if($mailLog->status === 'sent')
    <!-- Mark as Bounced Section -->
    <div class="bg-white rounded-lg shadow mt-6">
        <div class="p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Manual Actions</h2>
            <p class="text-gray-600 mb-4">
                If you received a bounce notification or know this email failed to deliver, you can manually mark it as bounced.
            </p>
            
            <form method="POST" action="{{ route('admin.mail-logs.bounce', $mailLog) }}" class="max-w-md">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bounce Reason</label>
                    <textarea name="reason" rows="3" 
                              class="w-full border border-gray-300 rounded-lg px-3 py-2" 
                              placeholder="Enter the bounce reason (e.g., DNS issues, recipient server rejection)"
                              required></textarea>
                </div>
                <button type="submit" 
                        class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition-colors"
                        onclick="return confirm('Mark this email as bounced?')">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Mark as Bounced
                </button>
            </form>
        </div>
    </div>
    @endif
</div>

<script>
function toggleView(view) {
    const htmlContent = document.getElementById('html-content');
    const rawContent = document.getElementById('raw-content');
    const htmlBtn = document.getElementById('html-btn');
    const rawBtn = document.getElementById('raw-btn');

    if (view === 'html') {
        htmlContent.classList.remove('hidden');
        rawContent.classList.add('hidden');
        htmlBtn.classList.remove('bg-gray-300', 'text-gray-700');
        htmlBtn.classList.add('bg-blue-500', 'text-white');
        rawBtn.classList.remove('bg-blue-500', 'text-white');
        rawBtn.classList.add('bg-gray-300', 'text-gray-700');
    } else {
        htmlContent.classList.add('hidden');
        rawContent.classList.remove('hidden');
        rawBtn.classList.remove('bg-gray-300', 'text-gray-700');
        rawBtn.classList.add('bg-blue-500', 'text-white');
        htmlBtn.classList.remove('bg-blue-500', 'text-white');
        htmlBtn.classList.add('bg-gray-300', 'text-gray-700');
    }
}
</script>
@endsection