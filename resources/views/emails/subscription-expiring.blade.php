@extends('emails.layout')

@section('content')
<div class="greeting">Hey {{ $user->name ?? 'Member' }} ⏰</div>

<div class="content">
    Your <strong>{{ $subscription->plan->name }}</strong> subscription is expiring soon, and we don't want you to lose access to all those premium features!
</div>

<div class="highlight-box">
    <h3>⚠️ Subscription Expiring</h3>
    <p>Your premium access expires on <strong>{{ $subscription->expires_at->format('F j, Y \a\t g:i A') }}</strong></p>
    <p style="margin-top: 10px;">
        @if(now()->diffInDays($subscription->expires_at) > 1)
            That's just <strong>{{ (int) now()->diffInDays($subscription->expires_at) }} days</strong> from now!
        @elseif(now()->diffInHours($subscription->expires_at) > 1)
            That's just <strong>{{ (int) now()->diffInHours($subscription->expires_at) }} hours</strong> from now!
        @else
            That's <strong>very soon</strong>!
        @endif
    </p>
</div>

<div class="content">
    <strong>Here's what you'll lose when your subscription expires:</strong>
</div>

<ul class="feature-list">
    @if($subscription->plan->badge_id)
    <li>Your exclusive <strong>{{ $subscription->plan->badge->name ?? 'VIP' }}</strong> badge</li>
    @endif
    @if($subscription->plan->group_id)
    <li>Access to the <strong>{{ $subscription->plan->group->name ?? 'Premium' }}</strong> member group</li>
    @endif
    @if($subscription->plan->xp_multiplier && $subscription->plan->xp_multiplier > 1)
    <li>Your <strong>{{ $subscription->plan->xp_multiplier }}x XP Multiplier</strong> boost</li>
    @endif
    <li>Priority support and faster response times</li>
    <li>Access to premium-only sections and content</li>
    <li>Exclusive events and giveaways</li>
    <li>Advanced profile customization options</li>
</ul>

<div class="content">
    <strong>Don't let your premium experience end!</strong> Renew your subscription now to keep enjoying all the exclusive benefits you've grown to love.
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="{{ route('subscriptions.plans') }}" class="btn">Renew Now</a>
    <a href="{{ route('subscriptions.my') }}" class="btn-secondary" style="margin-left: 10px;">Manage Subscription</a>
</div>

<div class="content" style="font-size: 14px; color: #a1a1aa;">
    <strong>Pro tip:</strong> Renewing before expiration ensures you don't lose any premium features or access to exclusive content.
</div>

<div style="margin-top: 30px; text-align: right;">
    <div style="color: #a1a1aa; font-style: italic;">— Don't miss out!</div>
    <div style="color: #a1a1aa; font-style: italic;">The {{ config('product.community.name') }} Team</div>
</div>
@endsection