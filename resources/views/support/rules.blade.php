@extends('layouts.app')

@section('title', 'Rules & Guidelines - ' . config('product.community.name'))
@section('description', 'Community rules, guidelines, and expectations for ' . config('product.community.name') . ' members.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="text-center mb-8 lg:mb-12">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white mb-4">Rules & Guidelines</h1>
            <p class="text-zinc-400 text-sm sm:text-base lg:text-lg max-w-2xl mx-auto">
                Our community guidelines help ensure {{ config('product.community.name') }} remains a welcoming and enjoyable place for everyone
            </p>
        </div>

        <!-- Last Updated -->
        <div class="mb-8 text-center">
            <p class="text-zinc-500 text-sm">
                <span class="material-icons mr-2 text-xs">calendar_today</span>
                Last updated: September 18, 2025
            </p>
        </div>

        <div class="space-y-8">
            <!-- Community Guidelines -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-blue-500 mr-3">groups</span>
                        Community Guidelines
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                                <span class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-sm mr-3">1</span>
                                Be Respectful and Courteous
                            </h3>
                            <ul class="space-y-2 text-zinc-300 ml-9">
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    Treat all community members with respect and kindness
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    No harassment, bullying, or discriminatory behavior
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    Disagreements are okay, but keep discussions civil and constructive
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                                <span class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-sm mr-3">2</span>
                                Keep Content Appropriate
                            </h3>
                            <ul class="space-y-2 text-zinc-300 ml-9">
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    No explicit, offensive, or inappropriate content
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    No hate speech, racism, sexism, or other forms of discrimination
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    Keep language clean and family-friendly
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                                <span class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-sm mr-3">3</span>
                                No Spam or Self-Promotion
                            </h3>
                            <ul class="space-y-2 text-zinc-300 ml-9">
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    Don't spam messages, topics, or repeat the same content
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    No excessive self-promotion or advertising without permission
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    Stay on-topic in forum discussions
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                                <span class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-sm mr-3">4</span>
                                Use Common Sense
                            </h3>
                            <ul class="space-y-2 text-zinc-300 ml-9">
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    If something seems wrong or inappropriate, don't do it
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    When in doubt, ask a moderator or administrator
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-circle text-zinc-500 mr-2 mt-2 text-xs"></i>
                                    Help maintain a positive community atmosphere
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gaming Rules -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-orange-500 mr-3">videogame_asset</span>
                        Gaming Rules
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3">Fair Play</h3>
                            <ul class="space-y-2 text-zinc-300">
                                <li class="flex items-start">
                                    <i class="fas fa-ban text-orange-400 mr-2 mt-2 text-xs"></i>
                                    <strong>No cheating, hacking, or exploiting:</strong> This includes aimbots, wallhacks, speed hacks, or any third-party software that gives unfair advantages
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-ban text-orange-400 mr-2 mt-2 text-xs"></i>
                                    <strong>No griefing:</strong> Don't deliberately ruin other players' gaming experience
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-ban text-orange-400 mr-2 mt-2 text-xs"></i>
                                    <strong>No team killing:</strong> Don't intentionally harm your teammates
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3">Server Etiquette</h3>
                            <ul class="space-y-2 text-zinc-300">
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Follow server-specific rules and listen to administrators
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Use appropriate usernames (no offensive or inappropriate names)
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Don't mic spam or play loud music over voice chat
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Forum Rules -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-green-500 mr-3">forum</span>
                        Forum & Messaging Rules
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3">Posting Guidelines</h3>
                            <ul class="space-y-2 text-zinc-300">
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Post topics in the appropriate forum categories
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Use descriptive titles for your topics
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Search before posting to avoid duplicates
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Provide context and details when asking for help
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3">Private Messages</h3>
                            <ul class="space-y-2 text-zinc-300">
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Respect others' privacy and don't share private conversations
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Don't send unsolicited messages or spam other members
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-400 mr-2 mt-2 text-xs"></i>
                                    Report harassment or inappropriate messages to administrators
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Consequences -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-gavel text-yellow-500 mr-3"></i>
                        Enforcement & Consequences
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3">Progressive Enforcement</h3>
                            <p class="text-zinc-300 mb-4">
                                We believe in giving members opportunities to learn and improve. Our enforcement typically follows this progression:
                            </p>
                            <ol class="space-y-3 text-zinc-300">
                                <li class="flex items-start">
                                    <span class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">1</span>
                                    <div>
                                        <strong>Verbal Warning:</strong> A friendly reminder about our rules
                                    </div>
                                </li>
                                <li class="flex items-start">
                                    <span class="w-6 h-6 bg-yellow-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">2</span>
                                    <div>
                                        <strong>Official Warning:</strong> A formal warning logged in your account
                                    </div>
                                </li>
                                <li class="flex items-start">
                                    <span class="w-6 h-6 bg-orange-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">3</span>
                                    <div>
                                        <strong>Temporary Suspension:</strong> Temporary restriction from servers or forums
                                    </div>
                                </li>
                                <li class="flex items-start">
                                    <span class="w-6 h-6 bg-orange-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">4</span>
                                    <div>
                                        <strong>Permanent Ban:</strong> Permanent removal from {{ config('product.community.name') }}
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-white mb-3">Serious Violations</h3>
                            <p class="text-zinc-300 mb-3">
                                Some violations may result in immediate permanent bans, including:
                            </p>
                            <ul class="space-y-2 text-zinc-300">
                                <li class="flex items-start">
                                    <i class="fas fa-exclamation-triangle text-orange-400 mr-2 mt-2 text-xs"></i>
                                    Severe harassment, threats, or doxxing
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-exclamation-triangle text-orange-400 mr-2 mt-2 text-xs"></i>
                                    Sharing illegal content or links
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-exclamation-triangle text-orange-400 mr-2 mt-2 text-xs"></i>
                                    Attempting to hack or exploit our systems
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-exclamation-triangle text-orange-400 mr-2 mt-2 text-xs"></i>
                                    Evading bans or creating multiple accounts
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Appeals Process -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-balance-scale text-purple-500 mr-3"></i>
                        Appeals Process
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <p class="text-zinc-300">
                            If you believe you've been unfairly punished, you have the right to appeal:
                        </p>
                        <ol class="space-y-3 text-zinc-300">
                            <li class="flex items-start">
                                <span class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">1</span>
                                <div>
                                    Visit the appropriate server's "Unban Appeals" forum or <a href="{{ route('support.contact') }}" class="text-orange-400 hover:text-orange-300">contact support</a>
                                </div>
                            </li>
                            <li class="flex items-start">
                                <span class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">2</span>
                                <div>
                                    Provide your username, the date of punishment, and a detailed explanation
                                </div>
                            </li>
                            <li class="flex items-start">
                                <span class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">3</span>
                                <div>
                                    Be honest and respectful in your appeal
                                </div>
                            </li>
                            <li class="flex items-start">
                                <span class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm mr-3 mt-0.5">4</span>
                                <div>
                                    Wait for a response from our team (usually within 24-48 hours)
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>

            <!-- Contact -->
            <div class="text-center bg-zinc-900 border border-zinc-800 rounded-lg p-8">
                <h2 class="text-xl font-bold text-white mb-4">Questions About Our Rules?</h2>
                <p class="text-zinc-400 mb-6">
                    If you have questions about our community guidelines or need clarification on any rules, don't hesitate to reach out.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('support.contact') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-md font-medium transition-colors">
                        <span class="material-icons mr-2">mail</span>
                        Contact Support
                    </a>
                    <a href="{{ route('forums.index') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-md font-medium transition-colors">
                        <span class="material-icons mr-2">forum</span>
                        Ask in Forums
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection