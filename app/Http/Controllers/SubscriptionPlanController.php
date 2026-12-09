<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionPlanController extends Controller
{
    /**
     * Display a listing of all subscription plans.
     */
    public function index()
    {
        $plans = SubscriptionPlan::with(['group', 'badge'])
            ->active()
            ->ordered()
            ->get();
        
        return view('subscriptions.plans', [
            'plans' => $plans
        ]);
    }

    /**
     * Show the details of a specific plan.
     */
    public function show(SubscriptionPlan $plan)
    {
        // Abort if plan is not active
        if (!$plan->is_active) {
            abort(404);
        }
        
        return view('subscriptions.show', [
            'plan' => $plan
        ]);
    }

    /**
     * Display the checkout page for a plan.
     */
    public function checkout(SubscriptionPlan $plan)
    {
        // Abort if plan is not active
        if (!$plan->is_active) {
            abort(404);
        }

        // Abort if user already has an active subscription
        if (auth()->user()->hasActiveSubscription()) {
            return redirect()->route('subscriptions.my')
                ->with('error', 'You already have an active subscription.');
        }
        
        return view('subscriptions.checkout', [
            'plan' => $plan
        ]);
    }
}