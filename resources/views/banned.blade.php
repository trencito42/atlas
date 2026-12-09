@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto p-6">
    <div class="bg-zinc-900 border border-red-800 rounded-lg p-6">
        <div class="flex items-center mb-4">
            <span class="material-icons text-red-500 text-4xl mr-3">gpp_bad</span>
            <h1 class="text-2xl font-semibold text-white">Account Banned</h1>
        </div>
        
        <x-ban-status-badge :user="Auth::user()" :showDetails="true" :showAppealLink="false" size="lg" />
        
        <p class="text-zinc-300 mb-6">Your community account is currently banned. While banned, you cannot participate in discussions, post content, or access most areas of the website.</p>
        
        <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-4 mb-6">
            <h3 class="text-lg font-medium text-white mb-2">What Can I Do?</h3>
            <p class="text-zinc-300 mb-4">If you believe this ban was applied in error or you have additional context to provide, you can submit an appeal below.</p>
            <div class="flex justify-center">
                <a href="{{ route('appeals.create') }}" class="px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded">
                    Submit Appeal
                </a>
            </div>
        </div>
        
        <div class="text-xs text-zinc-500 mt-6 text-center">
            If you have any questions, please contact the administrators through Discord or other available channels.
        </div>
    </div>
</div>
@endsection