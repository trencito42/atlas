@extends('emails.layout')

@section('content')
<div class="greeting">Welcome to Premium, {{ $user->name ?? 'Member' }}! 🎉</div>

<div class="content">
    Your <strong>{{ $subscription->plan->name }}</strong> subscription is now active and ready to use!
</div>

<div class="highlight-box">
    <h3>🚀 Your Premium Benefits</h3>
    <p>You now have access to exclusive features and content that enhance your gaming experience on {{ config('product.community.name') }}.</p>
</div>

<div class="content">
    <strong>Here's what you've unlocked:</strong>
</div>

<ul class="feature-list">
    @if($subscription->plan->badge_id)
    <li>Exclusive <strong>{{ $subscription->plan->badge->name ?? 'VIP' }}</strong> badge to show off your status</li>
    @endif
    @if($subscription->plan->group_id)
    <li>Access to the <strong>{{ $subscription->plan->group->name ?? 'Premium' }}</strong> member group</li>
    @endif
    @if($subscription->plan->xp_multiplier && $subscription->plan->xp_multiplier > 1)
    <li><strong>{{ $subscription->plan->xp_multiplier }}x XP Multiplier</strong> - Level up faster than ever!</li>
    @endif
    <li>Priority support and faster response times</li>
    <li>Access to premium-only sections of the community</li>
    <li>Exclusive events and giveaways</li>
    <li>Advanced customization options for your profile</li>
</ul>

<div class="content">
    <strong>Subscription Details:</strong>
</div>

<div style="background-color: #292524; padding: 20px; border-radius: 8px; margin: 20px 0;">
    <table style="width: 100%; color: #f4f4f5;">
        <tr>
            <td style="padding: 8px 0; color: #a1a1aa;">Plan:</td>
            <td style="padding: 8px 0; font-weight: 600;">{{ $subscription->plan->name }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #a1a1aa;">Started:</td>
            <td style="padding: 8px 0;">{{ $subscription->starts_at->format('F j, Y \a\t g:i A') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #a1a1aa;">Expires:</td>
            <td style="padding: 8px 0;">{{ $subscription->expires_at->format('F j, Y \a\t g:i A') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #a1a1aa;">Duration:</td>
            <td style="padding: 8px 0;"><span class="status-success">{{ $subscription->plan->duration_days }} days</span></td>
        </tr>
    </table>
</div>

<div class="content">
    Ready to explore your new premium features? Jump back into the community and see what's new!
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="{{ route('home') }}" class="btn">Explore Premium Features</a>
    <a href="{{ route('subscriptions.my') }}" class="btn-secondary" style="margin-left: 10px;">Manage Subscription</a>
</div>

<div class="content">
    Got questions about your subscription? Our support team is here to help you get the most out of your premium experience.
</div>

<div style="margin-top: 30px; text-align: right;">
    <div style="color: #a1a1aa; font-style: italic;">— Welcome to the VIP club!</div>
    <div style="color: #a1a1aa; font-style: italic;">The {{ config('product.community.name') }} Team</div>
</div>
@endsection