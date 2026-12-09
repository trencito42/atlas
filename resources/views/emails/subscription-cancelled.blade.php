@extends('emails.layout')

@section('content')
<div class="greeting">Hey {{ $user->name ?? 'Member' }} 👋</div>

<div class="content">
    We wanted to let you know that your <strong>{{ $subscription->plan->name }}</strong> subscription has been cancelled.
</div>

@if($reason)
<div class="highlight-box">
    <h3>Cancellation Reason</h3>
    <p>{{ $reason }}</p>
</div>
@endif

<div class="content">
    <strong>Here's what this means for your account:</strong>
</div>

<ul class="feature-list">
    <li>Your premium features and special access have been removed</li>
    <li>You'll no longer receive VIP benefits or exclusive content</li>
    <li>Your account will return to standard member privileges</li>
    @if($subscription->plan->badge_id)
    <li>Your <strong>{{ $subscription->plan->badge->name ?? 'VIP' }}</strong> badge has been removed</li>
    @endif
    @if($subscription->plan->group_id)
    <li>You've been removed from the <strong>{{ $subscription->plan->group->name ?? 'Premium' }}</strong> group</li>
    @endif
</ul>

<div class="divider"></div>

<div class="content">
    We really hate to see you go! If there's anything we could have done better, we'd love to hear from you.
</div>

<div class="content">
    <strong>Want to come back?</strong> You can reactivate your subscription anytime and pick up right where you left off.
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="{{ route('subscriptions.plans') }}" class="btn">Browse Our Plans</a>
</div>

<div class="content">
    Thanks for being part of the {{ config('product.community.name') }} community. You're always welcome back!
</div>

<div style="margin-top: 30px; text-align: right;">
    <div style="color: #a1a1aa; font-style: italic;">— The {{ config('product.community.name') }} Team</div>
</div>
@endsection