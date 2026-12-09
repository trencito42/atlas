@extends('layouts.app')

@section('title', 'Help Center - ' . config('product.community.name'))
@section('description', 'Find answers to common questions and learn how to use ' . config('product.community.name') . ' features.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="text-center mb-8 lg:mb-12">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white mb-4">Help Center</h1>
            <p class="text-zinc-400 text-sm sm:text-base lg:text-lg max-w-2xl mx-auto">
                Find answers to common questions and learn how to make the most of {{ config('product.community.name') }}
            </p>
        </div>

        <!-- Quick Links -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 lg:mb-12">
            <a href="{{ route('support.contact') }}" 
               class="bg-zinc-900 border border-zinc-800 hover:border-zinc-700 rounded-lg p-6 transition-colors group">
                <div class="text-center">
                    <div class="w-12 h-12 bg-red-500/20 text-red-400 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-xl">mail</span>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2 group-hover:text-red-400 transition-colors">Contact Support</h3>
                    <p class="text-zinc-400 text-sm">Get personalized help from our team</p>
                </div>
            </a>

            <a href="{{ route('support.rules') }}" 
               class="bg-zinc-900 border border-zinc-800 hover:border-zinc-700 rounded-lg p-6 transition-colors group">
                <div class="text-center">
                    <div class="w-12 h-12 bg-blue-500/20 text-blue-400 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-xl">gavel</span>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2 group-hover:text-blue-400 transition-colors">Rules & Guidelines</h3>
                    <p class="text-zinc-400 text-sm">Community rules and expectations</p>
                </div>
            </a>

            <a href="{{ route('forums.index') }}" 
               class="bg-zinc-900 border border-zinc-800 hover:border-zinc-700 rounded-lg p-6 transition-colors group">
                <div class="text-center">
                    <div class="w-12 h-12 bg-green-500/20 text-green-400 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-xl">forum</span>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2 group-hover:text-green-400 transition-colors">Community Forums</h3>
                    <p class="text-zinc-400 text-sm">Ask questions and get help from other players</p>
                </div>
            </a>
        </div>

        <!-- FAQ Sections -->
        <div class="space-y-8">
            <!-- Getting Started -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-red-500 mr-3">rocket_launch</span>
                        Getting Started
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I create an account?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Click the "Register" button in the top navigation, fill out the registration form with your details, 
                            and verify your email address. You'll automatically be assigned the "Member" role and can start 
                            participating in the community immediately.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I join game servers?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Visit the <a href="{{ route('servers.index') }}" class="text-red-400 hover:text-red-300">Servers</a> 
                            page to see all available game servers. Click on any server to view its details, current player count, 
                            and copy the server address to connect directly from your game client.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I participate in forums?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Browse the <a href="{{ route('forums.index') }}" class="text-red-400 hover:text-red-300">Forums</a> 
                            to find topics that interest you. You can create new topics, reply to existing ones, and participate 
                            in server-specific discussions. Each server has its own forums for admin requests and general discussion.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Account & Profile -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-blue-500 mr-3">person</span>
                        Account & Profile
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I update my profile?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Click on your username in the top navigation and select "Profile" to edit your personal information, 
                            upload an avatar, and manage your account settings.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I send private messages?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Visit the <a href="{{ route('members.index') }}" class="text-red-400 hover:text-red-300">Members</a> 
                            page and click the "Message" button next to any member you'd like to contact. You can also access 
                            your messages through the "Messages" link in the navigation.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">What are user roles?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            {{ config('product.community.name') }} has three main roles: <span class="text-green-400">Members</span> (default users), 
                            <span class="text-yellow-400">Moderators</span> (can moderate forums and help users), and 
                            <span class="text-red-400">Admins</span> (full access to manage the network).
                        </p>
                    </div>
                </div>
            </div>

            <!-- Gaming & Servers -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-green-500 mr-3">videogame_asset</span>
                        Gaming & Servers
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">What games do you support?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            {{ config('product.community.name') }} supports Counter-Strike 2, Counter-Strike 1.6, Minecraft, SA-MP, RageMP, and FiveM servers. 
                            Each game type has dedicated server monitoring and community forums.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I request admin privileges?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Each server has its own "Admin Requests" forum where you can submit applications for administrative 
                            privileges. Make sure to follow the server's specific requirements and be an active, helpful member 
                            of the community.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">How do I appeal a ban?</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            If you've been banned from a server, visit that server's "Unban Appeals" forum to submit your appeal. 
                            Be honest about what happened and explain why you believe the ban should be lifted.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Technical Support -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-yellow-500 mr-3">build</span>
                        Technical Support
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">I can't connect to a server</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            First, check if the server is online by looking at its status on the server page. Make sure you're 
                            using the correct IP address and port. If the server appears offline but you think it should be online, 
                            contact an administrator.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">I forgot my password</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Use the "Forgot Password" link on the login page to reset your password. You'll receive an email 
                            with instructions to create a new password.
                        </p>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">The website isn't working properly</h3>
                        <p class="text-zinc-300 leading-relaxed">
                            Try clearing your browser cache and cookies, or try accessing the site in an incognito/private window. 
                            If problems persist, please <a href="{{ route('support.contact') }}" class="text-red-400 hover:text-red-300">contact support</a> 
                            with details about the issue.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Still Need Help -->
        <div class="mt-12 text-center">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-8">
                <h2 class="text-xl font-bold text-white mb-4">Still need help?</h2>
                <p class="text-zinc-400 mb-6">
                    Can't find the answer you're looking for? Our support team is here to help!
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('support.contact') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-red-500 hover:bg-red-600 text-white rounded-md font-medium transition-colors">
                        <span class="material-icons mr-2">mail</span>
                        Contact Support
                    </a>
                    <a href="{{ route('forums.index') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-md font-medium transition-colors">
                        <span class="material-icons mr-2">forum</span>
                        Ask the Community
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection