@extends('layouts.app')

@section('title', 'Privacy Policy - ' . config('product.community.name'))
@section('description', 'Learn how ' . config('product.community.name') . ' protects and handles your personal information and data.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="text-center mb-8 lg:mb-12">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white mb-4">Privacy Policy</h1>
            <p class="text-zinc-400 text-sm sm:text-base lg:text-lg max-w-2xl mx-auto">
                Your privacy is important to us. This policy explains how we collect, use, and protect your information.
            </p>
        </div>

        <!-- Last Updated -->
        <div class="mb-8 text-center">
            <p class="text-zinc-500 text-sm">
                <span class="material-icons text-sm mr-2">calendar_today</span>
                Last updated: September 18, 2025
            </p>
        </div>

        <div class="space-y-8">
            <!-- Introduction -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h2 class="text-xl font-bold text-white mb-4 flex items-center">
                    <span class="material-icons text-blue-500 mr-3">shield</span>
                    Introduction
                </h2>
                <div class="space-y-4 text-zinc-300 leading-relaxed">
                    <p>
                        {{ config('product.community.name') }} ("we," "our," or "us") operates the {{ request()->getHost() }} website and gaming community services. 
                        This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you 
                        visit our website, participate in our forums, connect to our game servers, or use our services.
                    </p>
                    <p>
                        By using our services, you consent to the data practices described in this policy. If you do not 
                        agree with the practices described in this policy, please do not access or use our services.
                    </p>
                </div>
            </div>

            <!-- Information We Collect -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-green-500 mr-3">storage</span>
                        Information We Collect
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Personal Information</h3>
                        <p class="text-zinc-300 mb-3">When you register for an account or use our services, we may collect:</p>
                        <ul class="space-y-2 text-zinc-300 ml-4">
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Email address (required for account creation and communication)
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Username/display name (chosen by you for community identification)
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Profile information (optional: avatar, bio, preferences)
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Contact information (if you reach out to support)
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Usage Information</h3>
                        <p class="text-zinc-300 mb-3">We automatically collect certain information about your use of our services:</p>
                        <ul class="space-y-2 text-zinc-300 ml-4">
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                IP address and location data (for security and server connectivity)
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Browser type, operating system, and device information
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Pages visited, time spent, and navigation patterns
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Game server connection logs and activity
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Content and Communications</h3>
                        <ul class="space-y-2 text-zinc-300 ml-4">
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Forum posts, topics, and comments you create
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Private messages sent through our platform
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                Support tickets and correspondence
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                                In-game chat logs (for moderation purposes)
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- How We Use Your Information -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-yellow-500 mr-3">settings</i>
                        How We Use Your Information
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-zinc-300">We use the information we collect for the following purposes:</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">check</i>
                                <div>
                                    <h4 class="text-white font-medium">Service Provision</h4>
                                    <p class="text-zinc-400 text-sm">Creating accounts, enabling forum participation, and game server access</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">check</i>
                                <div>
                                    <h4 class="text-white font-medium">Communication</h4>
                                    <p class="text-zinc-400 text-sm">Sending important updates, responding to support requests</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">check</i>
                                <div>
                                    <h4 class="text-white font-medium">Community Management</h4>
                                    <p class="text-zinc-400 text-sm">Moderating content, enforcing rules, preventing abuse</p>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">check</i>
                                <div>
                                    <h4 class="text-white font-medium">Security</h4>
                                    <p class="text-zinc-400 text-sm">Protecting against fraud, unauthorized access, and security threats</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">check</i>
                                <div>
                                    <h4 class="text-white font-medium">Improvement</h4>
                                    <p class="text-zinc-400 text-sm">Analyzing usage patterns to enhance our services</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">check</i>
                                <div>
                                    <h4 class="text-white font-medium">Legal Compliance</h4>
                                    <p class="text-zinc-400 text-sm">Meeting legal obligations and protecting our rights</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Information Sharing -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-orange-500 mr-3">share</i>
                        Information Sharing and Disclosure
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div class="bg-orange-500/10 border border-orange-500/30 rounded-lg p-4">
                        <h3 class="text-orange-400 font-semibold mb-2 flex items-center">
                            <i class="material-icons !text-base mr-2">warning</i>
                            We Do Not Sell Your Data
                        </h3>
                        <p class="text-zinc-300 text-sm">
                            {{ config('product.community.name') }} does not sell, rent, or trade your personal information to third parties for marketing purposes.
                        </p>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">When We May Share Information</h3>
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-white font-medium mb-2">Service Providers</h4>
                                <p class="text-zinc-300 text-sm">
                                    We may share information with trusted third-party service providers who help us operate our services 
                                    (hosting, analytics, support tools). These providers are bound by confidentiality agreements.
                                </p>
                            </div>
                            <div>
                                <h4 class="text-white font-medium mb-2">Legal Requirements</h4>
                                <p class="text-zinc-300 text-sm">
                                    We may disclose information if required by law, court order, or to protect our rights, property, 
                                    or safety, or that of our users or others.
                                </p>
                            </div>
                            <div>
                                <h4 class="text-white font-medium mb-2">Public Content</h4>
                                <p class="text-zinc-300 text-sm">
                                    Content you post in forums is publicly visible. Your username and profile information may be 
                                    visible to other community members.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Security -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-purple-500 mr-3">lock</i>
                        Data Security
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-zinc-300">
                        We implement appropriate technical and organizational measures to protect your personal information:
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <i class="material-icons !text-base text-green-400 mr-3">shield</i>
                                <span class="text-zinc-300">SSL/TLS encryption for data transmission</span>
                            </div>
                            <div class="flex items-center">
                                <i class="material-icons !text-base text-green-400 mr-3">database</i>
                                <span class="text-zinc-300">Secure database storage with access controls</span>
                            </div>
                            <div class="flex items-center">
                                <i class="material-icons !text-base text-green-400 mr-3">key</i>
                                <span class="text-zinc-300">Password hashing and secure authentication</span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <i class="material-icons !text-base text-green-400 mr-3">visibility</i>
                                <span class="text-zinc-300">Regular security monitoring and updates</span>
                            </div>
                            <div class="flex items-center">
                                <i class="material-icons !text-base text-green-400 mr-3">manage_accounts</i>
                                <span class="text-zinc-300">Limited access to personal data by staff</span>
                            </div>
                            <div class="flex items-center">
                                <i class="material-icons !text-base text-green-400 mr-3">backup</i>
                                <span class="text-zinc-300">Regular backups and disaster recovery</span>
                            </div>
                        </div>
                    </div>
                    <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-lg p-4 mt-6">
                        <p class="text-yellow-300 text-sm">
                            <i class="material-icons !text-base mr-2">info</i>
                            While we strive to protect your information, no method of transmission over the internet or electronic 
                            storage is 100% secure. We cannot guarantee absolute security.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Your Rights -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-blue-500 mr-3">admin_panel_settings</i>
                        Your Rights and Choices
                    </h2>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Account Management</h3>
                        <ul class="space-y-2 text-zinc-300">
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-blue-400 mr-3 mt-1">edit</i>
                                <div>
                                    <strong>Update Information:</strong> You can update your profile information through your account settings
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-blue-400 mr-3 mt-1">download</i>
                                <div>
                                    <strong>Data Export:</strong> Request a copy of your personal data by contacting support
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-blue-400 mr-3 mt-1">delete</i>
                                <div>
                                    <strong>Account Deletion:</strong> You can delete your account, which will remove your personal information
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Communication Preferences</h3>
                        <ul class="space-y-2 text-zinc-300">
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">mail</i>
                                <div>
                                    You can opt out of promotional emails (account-related emails may still be sent)
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-green-400 mr-3 mt-1">notifications</i>
                                <div>
                                    Manage notification preferences in your account settings
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-white mb-3">Content Control</h3>
                        <ul class="space-y-2 text-zinc-300">
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-purple-400 mr-3 mt-1">edit</i>
                                <div>
                                    Edit or delete your forum posts and topics (subject to community guidelines)
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="material-icons !text-base text-purple-400 mr-3 mt-1">visibility_off</i>
                                <div>
                                    Control privacy settings for your profile information
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Data Retention -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-orange-500 mr-3">schedule</i>
                        Data Retention
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-zinc-300">
                        We retain your information for as long as necessary to provide our services and fulfill the purposes outlined in this policy:
                    </p>
                    <ul class="space-y-3 text-zinc-300">
                        <li class="flex items-start">
                            <i class="material-icons !text-base text-orange-400 mr-3 mt-1">person</i>
                            <div>
                                <strong>Account Data:</strong> Retained while your account is active, plus a reasonable period after deletion for legal/security purposes
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="material-icons !text-base text-orange-400 mr-3 mt-1">chat_bubble</i>
                            <div>
                                <strong>Public Content:</strong> Forum posts may be retained for community continuity, but can be anonymized upon request
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="material-icons !text-base text-orange-400 mr-3 mt-1">show_chart</i>
                            <div>
                                <strong>Usage Logs:</strong> Typically retained for 12-24 months for security and analytical purposes
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="material-icons !text-base text-orange-400 mr-3 mt-1">gavel</i>
                            <div>
                                <strong>Legal Compliance:</strong> Some data may be retained longer if required by law or for legal proceedings
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Children's Privacy -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-pink-500 mr-3">child_care</i>
                        Children's Privacy
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-zinc-300">
                        Our services are not intended for children under the age of 13. We do not knowingly collect personal 
                        information from children under 13. If you are a parent or guardian and believe your child has provided 
                        us with personal information, please contact us immediately.
                    </p>
                    <p class="text-zinc-300">
                        For users between 13 and 18, we recommend parental guidance when using our gaming and community services.
                    </p>
                </div>
            </div>

            <!-- Changes to Privacy Policy -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="material-icons !text-base text-indigo-500 mr-3">edit</i>
                        Changes to This Privacy Policy
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-zinc-300">
                        We may update this Privacy Policy from time to time to reflect changes in our practices, technology, 
                        legal requirements, or other factors. When we make changes:
                    </p>
                    <ul class="space-y-2 text-zinc-300 ml-4">
                        <li class="flex items-start">
                            <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                            We will update the "Last Updated" date at the top of this policy
                        </li>
                        <li class="flex items-start">
                            <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                            For material changes, we will provide notice through our website or email
                        </li>
                        <li class="flex items-start">
                            <i class="material-icons !text-xs text-zinc-500 mr-2 mt-2">circle</i>
                            Your continued use of our services after changes constitutes acceptance
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="p-6 border-b border-zinc-800">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <span class="material-icons text-orange-500 mr-3">mail</span>
                        Contact Us
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-zinc-300">
                        If you have questions, concerns, or requests regarding this Privacy Policy or our handling of your personal information, please contact us:
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <span class="material-icons text-orange-400 mr-3">mail</span>
                                <div>
                                    <p class="text-white font-medium">Email</p>
                                    <p class="text-zinc-400">{{ config('product.community.support_email') }}</p>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <span class="material-icons text-orange-400 mr-3">language</span>
                                <div>
                                    <p class="text-white font-medium">Website</p>
                                    <p class="text-zinc-400">{{ request()->getHost() }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <a href="{{ route('support.contact') }}" 
                               class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-md font-medium transition-colors">
                                <span class="material-icons mr-2">send</span>
                                Contact Support
                            </a>
                            <p class="text-zinc-400 text-sm">
                                We will respond to privacy-related inquiries within 30 days.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
