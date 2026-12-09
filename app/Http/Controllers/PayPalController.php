<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use App\Models\UserSubscription;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PayPal Payments Standard + Instant Payment Notification (IPN) handler.
 *
 * The merchant account and sandbox mode come from config('services.paypal').
 * Each IPN is verified with PayPal, matched against the configured receiver
 * and the plan price, and processed at most once per transaction id.
 */
class PayPalController extends Controller
{
    public static function checkoutUrl(): string
    {
        return config('services.paypal.sandbox', true)
            ? 'https://www.sandbox.paypal.com/cgi-bin/webscr'
            : 'https://www.paypal.com/cgi-bin/webscr';
    }

    public static function verifyUrl(): string
    {
        return config('services.paypal.sandbox', true)
            ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr'
            : 'https://ipnpb.paypal.com/cgi-bin/webscr';
    }

    public function handleIPN(Request $request)
    {
        $txnId = (string) $request->input('txn_id', '');

        // Log only non-sensitive identifiers, never the full payload (payer data).
        Log::info('PayPal IPN received', [
            'txn_id' => $txnId,
            'payment_status' => $request->input('payment_status'),
            'item_number' => $request->input('item_number'),
        ]);

        $receiver = config('services.paypal.receiver_email');
        if (empty($receiver)) {
            Log::error('PayPal IPN rejected: services.paypal.receiver_email is not configured');

            return response('NOT CONFIGURED', 503);
        }

        if (! $this->verifyIPN($request)) {
            return response('INVALID', 400);
        }

        if (strcasecmp((string) $request->input('receiver_email'), (string) $receiver) !== 0) {
            Log::warning('PayPal IPN: receiver mismatch', ['txn_id' => $txnId]);

            return response('INVALID', 400);
        }

        if ($txnId === '') {
            return response('INVALID', 400);
        }

        $paymentStatus = $request->input('payment_status');

        if ($paymentStatus === 'Refunded' || $paymentStatus === 'Reversed') {
            $this->handleRefund((string) $request->input('parent_txn_id', $txnId));

            return response('OK', 200);
        }

        if ($paymentStatus !== 'Completed') {
            return response('OK', 200);
        }

        // custom = "<userId>-<planId>-<timestamp>"
        $parts = explode('-', (string) $request->input('custom', ''));
        if (count($parts) < 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            Log::warning('PayPal IPN: invalid custom field', ['txn_id' => $txnId]);

            return response('INVALID', 400);
        }

        $user = User::find((int) $parts[0]);
        $plan = SubscriptionPlan::find((int) $parts[1]);
        if (! $user || ! $plan) {
            Log::warning('PayPal IPN: user or plan not found', ['txn_id' => $txnId]);

            return response('INVALID', 400);
        }

        // Compare money as integer cents, and check the currency.
        $paidCents = (int) round(((float) $request->input('mc_gross')) * 100);
        $expectedCents = (int) round(((float) $plan->price) * 100);
        if ($paidCents !== $expectedCents
            || strcasecmp((string) $request->input('mc_currency'), (string) ($plan->currency ?: 'USD')) !== 0) {
            Log::warning('PayPal IPN: amount or currency mismatch', ['txn_id' => $txnId, 'plan_id' => $plan->id]);

            return response('INVALID', 400);
        }

        // Serialize processing of the same transaction id (PayPal retries IPNs).
        $lock = Cache::lock('paypal-ipn:'.$txnId, 30);
        if (! $lock->get()) {
            return response('RETRY', 409);
        }

        try {
            DB::transaction(function () use ($user, $plan, $txnId, $request) {
                $alreadyProcessed = UserSubscription::where('payment_id', $txnId)->lockForUpdate()->exists()
                    || SubscriptionTransaction::where('transaction_id', $txnId)->lockForUpdate()->exists();

                if ($alreadyProcessed) {
                    Log::info('PayPal IPN: duplicate transaction ignored', ['txn_id' => $txnId]);

                    return;
                }

                $this->createSubscription($user, $plan, $txnId, $request->input('mc_gross'), $request->input('mc_currency'));
            });
        } finally {
            $lock->release();
        }

        return response('OK', 200);
    }

    private function verifyIPN(Request $request): bool
    {
        // PayPal requires the original form fields echoed back, prefixed by cmd.
        $data = array_merge(['cmd' => '_notify-validate'], $request->post());

        try {
            $response = Http::asForm()->timeout(20)->post(self::verifyUrl(), $data);

            if (trim($response->body()) === 'VERIFIED') {
                return true;
            }

            Log::warning('PayPal IPN verification failed', ['status' => $response->status()]);

            return false;
        } catch (\Throwable $e) {
            Log::error('PayPal IPN verification error', ['error' => $e->getMessage()]);

            return false;
        }
    }

    private function createSubscription(User $user, SubscriptionPlan $plan, string $txnId, $amount, $currency): UserSubscription
    {
        $subscription = $user->subscribeToPlan($plan, [
            'payment_id' => $txnId,
            'payment_provider' => 'paypal',
            'transaction_id' => $txnId,
            'status' => 'completed',
        ]);

        Log::info('Subscription created via PayPal', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'subscription_id' => $subscription->id,
            'txn_id' => $txnId,
        ]);

        return $subscription;
    }

    private function handleRefund(string $txnId): void
    {
        $subscription = UserSubscription::where('payment_id', $txnId)->first();

        if ($subscription) {
            $subscription->update([
                'status' => 'cancelled',
                'is_cancelled' => true,
                'cancelled_at' => Carbon::now(),
            ]);

            Log::info('Subscription cancelled due to refund', [
                'subscription_id' => $subscription->id,
                'txn_id' => $txnId,
            ]);
        }
    }

    public function success(Request $request)
    {
        return view('subscriptions.success', [
            'txn_id' => $request->input('tx'),
            'amount' => $request->input('amt'),
            'currency' => $request->input('cc'),
        ]);
    }

    public function cancel(Request $request)
    {
        return view('subscriptions.cancelled');
    }
}
