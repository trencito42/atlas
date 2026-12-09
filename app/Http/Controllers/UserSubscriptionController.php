<?php

namespace App\Http\Controllers;

use App\Models\UserSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class UserSubscriptionController extends Controller
{
    /**
     * Display the user's active subscription.
     */
    public function index()
    {
        $subscription = auth()->user()->activeSubscriptions()->with('plan')->first();
        $transactions = auth()->user()->subscriptionTransactions()
            ->latest()
            ->take(5)
            ->get();
        
        return view('subscriptions.my', [
            'subscription' => $subscription,
            'transactions' => $transactions
        ]);
    }

    /**
     * Process a subscription purchase.
     */
    public function purchase(Request $request, SubscriptionPlan $plan)
    {
        // Validate the request
        $request->validate([
            'payment_method' => 'required|string',
            'auto_renew' => 'sometimes|boolean',
        ]);

        // Placeholder for payment processing logic
        $paymentResult = $this->processPayment($request, $plan);
        
        if ($paymentResult['success']) {
            // Create subscription
            $subscription = auth()->user()->subscribeToPlan($plan, [
                'auto_renew' => $request->auto_renew ?? false,
                'payment_id' => $paymentResult['payment_id'] ?? null,
                'payment_provider' => $request->payment_method,
                'transaction_id' => $paymentResult['transaction_id'] ?? null,
                'status' => 'completed'
            ]);
            
            return redirect()->route('subscriptions.my')
                ->with('success', 'Thank you for your purchase! Your subscription is now active.');
        }
        
        return back()->with('error', $paymentResult['message']);
    }
    
    /**
     * Cancel a subscription.
     */
    public function cancel(Request $request, UserSubscription $subscription)
    {
        // Ensure user owns this subscription
        $this->authorize('cancel', $subscription);
        
        $request->validate([
            'reason' => 'nullable|string|max:500'
        ]);

        auth()->user()->cancelSubscription($subscription, $request->reason);
        
        return redirect()->route('subscriptions.my')
            ->with('success', 'Your subscription has been cancelled.');
    }
    
    /**
     * Process payment (placeholder - would be replaced with real payment provider).
     */
    private function processPayment(Request $request, SubscriptionPlan $plan): array
    {
        // This is a placeholder for demonstration - in a real app, this would integrate 
        // with a payment provider like Stripe or PayPal
        
        // Simulating successful payment for now
        return [
            'success' => true,
            'payment_id' => 'pay_' . time() . rand(1000, 9999),
            'transaction_id' => 'txn_' . time() . rand(1000, 9999),
            'message' => 'Payment processed successfully'
        ];
        
        // Example for failure case:
        // return [
        //    'success' => false,
        //    'message' => 'Payment processing failed. Please try again.'
        // ];
    }
}