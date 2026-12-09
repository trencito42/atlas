<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\Group;
use App\Models\UserSubscription;
use App\Models\User;
use App\Models\SubscriptionTransaction;
use App\Notifications\SubscriptionGifted;
use App\Notifications\SubscriptionActivated;
use Illuminate\Http\Request;

class AdminSubscriptionController extends Controller
{
    /**
     * Display a listing of all plans.
     */
    public function index()
    {
        $plans = SubscriptionPlan::orderBy('sort_order')->get();
        $activeSubscriptions = UserSubscription::active()->count();
        
        return view('admin.subscriptions.index', [
            'plans' => $plans,
            'activeSubscriptions' => $activeSubscriptions
        ]);
    }
    
    /**
     * Show the form for creating a new plan.
     */
    public function create()
    {
        $groups = Group::orderByDesc('priority')->get();
        
        return view('admin.subscriptions.create', [
            'groups' => $groups
        ]);
    }
    
    /**
     * Store a newly created plan in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:subscription_plans',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'duration_days' => 'required|integer|min:1',
            'color' => 'required|string|max:7',
            'icon' => 'nullable|string|max:50',
            'group_id' => 'nullable|exists:groups,id',
            'xp_multiplier' => 'required|numeric|min:1|max:10',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'server_benefits' => 'nullable|array',
            'server_benefits.*' => 'string',
            'image_url' => 'nullable|string',
            'badge_id' => 'nullable|string',
            'all_servers_access' => 'boolean',
            'server_ids' => 'nullable|array',
            'server_ids.*' => 'integer|exists:servers,id',
            'theme' => 'nullable|string',
            'perks' => 'nullable|array',
            'perks.*' => 'string'
        ]);
        
        SubscriptionPlan::create($validated);
        
        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription plan created successfully.');
    }
    
    /**
     * Show the form for editing a plan.
     */
    public function edit(SubscriptionPlan $plan)
    {
        $groups = Group::orderByDesc('priority')->get();
        
        return view('admin.subscriptions.edit', [
            'plan' => $plan,
            'groups' => $groups
        ]);
    }
    
    /**
     * Update the specified plan in storage.
     */
    public function update(Request $request, SubscriptionPlan $plan)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:subscription_plans,slug,' . $plan->id,
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'duration_days' => 'required|integer|min:1',
            'color' => 'required|string|max:7',
            'icon' => 'nullable|string|max:50',
            'group_id' => 'nullable|exists:groups,id',
            'xp_multiplier' => 'required|numeric|min:1|max:10',
            'sort_order' => 'nullable|integer',
            'is_active' => 'sometimes|boolean',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'server_benefits' => 'nullable|array',
            'server_benefits.*' => 'string',
            'image_url' => 'nullable|string',
            'badge_id' => 'nullable|string',
            'all_servers_access' => 'sometimes|boolean',
            'server_ids' => 'nullable|array',
            'server_ids.*' => 'integer|exists:servers,id',
            'theme' => 'nullable|string',
            'perks' => 'nullable|array',
            'perks.*' => 'string'
        ]);

        // Handle boolean fields - convert string values to boolean
        $validated['is_active'] = filter_var($request->input('is_active', false), FILTER_VALIDATE_BOOLEAN);
        $validated['all_servers_access'] = filter_var($request->input('all_servers_access', false), FILTER_VALIDATE_BOOLEAN);
        
        $plan->update($validated);

        // Propagate benefit changes to existing active subscribers
        try {
            $originalGroupId = $plan->getOriginal('group_id');
            $originalBadgeId = $plan->getOriginal('badge_id');
            $originalXpMult   = (float) ($plan->getOriginal('xp_multiplier') ?? 1);

            $newGroupId = $plan->group_id;
            $newBadgeId = $plan->badge_id;
            $newXpMult  = (float) ($plan->xp_multiplier ?? 1);

            // Only proceed if any relevant field changed
            if ($originalGroupId != $newGroupId || $originalBadgeId != $newBadgeId || $originalXpMult != $newXpMult) {
                $activeSubs = \App\Models\UserSubscription::with(['user'])
                    ->where('plan_id', $plan->id)
                    ->where('status', 'active')
                    ->where('expires_at', '>', now())
                    ->get();

                foreach ($activeSubs as $sub) {
                    $user = $sub->user; if (!$user) { continue; }

                    // Sync group changes
                    if ($newGroupId && !$user->groups()->where('groups.id', $newGroupId)->exists()) {
                        $user->groups()->attach($newGroupId);
                    }
                    if ($originalGroupId && $originalGroupId != $newGroupId) {
                        $otherActiveWithOldGroup = $user->subscriptions()
                            ->whereNot('id', $sub->id)
                            ->where('status', 'active')
                            ->where('expires_at', '>', now())
                            ->whereHas('plan', function($q) use ($originalGroupId) { $q->where('group_id', $originalGroupId); })
                            ->exists();
                        if (!$otherActiveWithOldGroup) {
                            $user->groups()->detach($originalGroupId);
                        }
                    }

                    // Sync badge changes
                    if ($newBadgeId) {
                        $user->badges()->syncWithoutDetaching([$newBadgeId]);
                    }
                    if ($originalBadgeId && $originalBadgeId != $newBadgeId) {
                        $otherActiveWithOldBadge = $user->subscriptions()
                            ->whereNot('id', $sub->id)
                            ->where('status', 'active')
                            ->where('expires_at', '>', now())
                            ->whereHas('plan', function($q) use ($originalBadgeId) { $q->where('badge_id', $originalBadgeId); })
                            ->exists();
                        $manuallyAssigned = $user->badges()
                            ->wherePivot('badge_id', $originalBadgeId)
                            ->wherePivot('awarded_by', '!=', null)
                            ->exists();
                        if (!$otherActiveWithOldBadge && !$manuallyAssigned) {
                            $user->badges()->detach($originalBadgeId);
                        }
                    }

                    // Recalculate XP multiplier (take highest across all active plans)
                    if ($originalXpMult != $newXpMult) {
                        $highest = $user->subscriptions()
                            ->where('status', 'active')
                            ->where('expires_at', '>', now())
                            ->whereHas('plan', function($q){ $q->where('xp_multiplier', '>', 1); })
                            ->with('plan')
                            ->get()
                            ->max('plan.xp_multiplier');
                        $user->update(['individual_xp_multiplier' => $highest ?: null]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::error('Failed to propagate plan changes: ' . $e->getMessage());
        }
        
        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription plan updated successfully.');
    }
    
    /**
     * Remove the specified plan from storage.
     */
    public function destroy(SubscriptionPlan $plan)
    {
        // Check if there are active subscriptions for this plan
        $activeCount = UserSubscription::where('plan_id', $plan->id)
            ->where('status', 'active')
            ->count();
            
        if ($activeCount > 0) {
            return back()->with('error', 'Cannot delete a plan with active subscriptions.');
        }
        
        $plan->delete();
        
        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription plan deleted successfully.');
    }
    
    /**
     * Display active subscriptions.
     */
    public function subscriptions()
    {
        $subscriptions = UserSubscription::with(['user', 'plan'])
            ->where('status', 'active')
            ->orderBy('expires_at')
            ->paginate(20);
            
        return view('admin.subscriptions.active', [
            'subscriptions' => $subscriptions
        ]);
    }
    
    /**
     * Display subscription transactions.
     */
    public function transactions(Request $request)
    {
        $query = \App\Models\SubscriptionTransaction::with(['user', 'subscription.plan']);
        
        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }
        
        // Apply status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        // Apply date filters
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        // Get results
        $transactions = $query->latest()->paginate(20);
            
        return view('admin.subscriptions.transactions', [
            'transactions' => $transactions
        ]);
    }
    
    /**
     * Extend a user's subscription.
     */
    public function extendSubscription(Request $request, UserSubscription $subscription)
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:365',
        ]);
        
        // Add days to the current expiration date
        $subscription->expires_at = $subscription->expires_at->addDays($validated['days']);
        $subscription->save();
        
        // Create a transaction record for this manual extension
        \App\Models\SubscriptionTransaction::create([
            'user_id' => $subscription->user_id,
            'subscription_id' => $subscription->id,
            'transaction_id' => 'MANUAL-' . uniqid(),
            'payment_provider' => 'admin',
            'status' => 'completed',
            'amount' => 0, // Manual extension is free
            'currency' => $subscription->plan->currency ?? 'USD',
            'transaction_type' => 'extension',
            'payment_data' => [
                'extended_by' => auth()->user()->name,
                'extended_by_id' => auth()->id(),
                'days_added' => $validated['days'],
                'notes' => $request->input('notes'),
            ],
        ]);
        
        return redirect()->back()->with('success', "Subscription extended by {$validated['days']} days.");
    }
    
    /**
     * Cancel a user's subscription.
     */
    public function cancelSubscription(UserSubscription $subscription)
    {
        $reason = 'Cancelled by administrator: ' . auth()->user()->name;
        
        // Use the enhanced cancelSubscription method that removes benefits and sends notifications
        $success = $subscription->user->cancelSubscription($subscription, $reason);
        
        if ($success) {
            // Create a transaction record for this administrative cancellation
            \App\Models\SubscriptionTransaction::create([
                'user_id' => $subscription->user_id,
                'subscription_id' => $subscription->id,
                'transaction_id' => 'ADMIN-CANCEL-' . uniqid(),
                'payment_provider' => 'admin',
                'status' => 'completed',
                'amount' => 0,
                'currency' => $subscription->plan->currency ?? 'USD',
                'transaction_type' => 'cancellation',
                'payment_data' => [
                    'cancelled_by' => auth()->user()->name,
                    'cancelled_by_id' => auth()->id(),
                    'reason' => $reason,
                ],
            ]);
            
            return redirect()->back()->with('success', 'Subscription has been cancelled. User benefits have been revoked and notification sent.');
        }
        
        return redirect()->back()->with('error', 'Failed to cancel subscription.');
    }

    /**
     * Show the form for gifting a subscription.
     */
    public function giftForm()
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.subscriptions.gift', compact('plans'));
    }

    /**
     * Process gifting a subscription.
     */
    public function giftSubscription(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|exists:users,name',
            'plan_id' => 'required|exists:subscription_plans,id',
            'custom_duration' => 'nullable|integer|min:1|max:3650',
            'gift_message' => 'nullable|string|max:500',
        ]);

        $user = User::where('name', $validated['username'])->first();
        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);

        // Determine duration
        $durationDays = $validated['custom_duration'] ?? $plan->duration_days;

        // Check if user already has an active subscription
        $activeSubscription = $user->activeSubscriptions()->first();
        if ($activeSubscription) {
            // Extend existing subscription
            $currentExpiresAt = \Carbon\Carbon::parse($activeSubscription->expires_at);
            $newExpiresAt = $currentExpiresAt->addDays($durationDays);
            
            $activeSubscription->update([
                'expires_at' => $newExpiresAt,
            ]);
            
            $subscriptionType = 'extended';
        } else {
            // Create new subscription
            $expiresAt = now()->addDays($durationDays);
            
            UserSubscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'starts_at' => now(),
                'expires_at' => $expiresAt,
                'status' => 'active',
                'payment_provider' => 'gift',
                'payment_id' => 'GIFT-' . strtoupper(uniqid()),
                'amount_paid' => 0.00,
                'currency' => $plan->currency,
            ]);
            
            $subscriptionType = 'new';
        }

        // Sync user groups and apply all subscription perks
        if ($plan->group_id) {
            if (!$user->groups->contains($plan->group_id)) {
                $user->groups()->attach($plan->group_id);
            }
        }

        // Add user to the subscription's badge if defined
        if ($plan->badge_id) {
            $user->badges()->syncWithoutDetaching([$plan->badge_id]);
        }

        // Set user's XP multiplier if plan has one
        if ($plan->xp_multiplier && $plan->xp_multiplier > 1) {
            $user->update(['individual_xp_multiplier' => $plan->xp_multiplier]);
        }

        // Create transaction record
        SubscriptionTransaction::create([
            'user_id' => $user->id,
            'subscription_id' => $activeSubscription->id ?? UserSubscription::where('user_id', $user->id)->latest()->first()->id,
            'transaction_id' => 'GIFT-' . strtoupper(uniqid()),
            'payment_provider' => 'gift',
            'status' => 'completed',
            'amount' => 0,
            'currency' => $plan->currency,
            'transaction_type' => 'gift',
            'payment_data' => [
                'gifted_by' => auth()->user()->name,
                'gifted_by_id' => auth()->id(),
                'duration_days' => $durationDays,
                'message' => $validated['gift_message'] ?? null,
            ],
        ]);

        // Send notifications to user
        $user->notify(new SubscriptionGifted(
            $plan,
            $subscriptionType,
            $durationDays,
            auth()->user(),
            $validated['gift_message'] ?? null
        ));

        // Also send activation notification (same as regular purchases)
        try {
            $currentSubscription = $activeSubscription ?? UserSubscription::where('user_id', $user->id)->latest()->first();
            if ($currentSubscription) {
                $user->notify(new SubscriptionActivated($currentSubscription));
            }
        } catch (\Throwable $e) {
            \Log::error('Failed to send subscription activation notification for gift: ' . $e->getMessage());
        }

        return redirect()->route('admin.subscriptions.active')
            ->with('success', "Successfully gifted {$plan->name} subscription to {$user->name} for {$durationDays} days!");
    }
}