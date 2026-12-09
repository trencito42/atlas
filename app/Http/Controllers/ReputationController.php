<?php

namespace App\Http\Controllers;

use App\Models\ReputationTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class ReputationController extends Controller
{
    public function tip(Request $request, User $user)
    {
        $this->authorize('view', $user); // or a custom policy if needed

        if ($user->id === Auth::id()) {
            return back()->withErrors('You cannot tip yourself.');
        }

        $key = 'tip:'.Auth::id().':'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors('Too many tips. Try later.');
        }
        RateLimiter::hit($key, 300);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:50'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        // Update receiver reputation atomically
        \DB::transaction(function () use ($validated, $user, $request) {
            ReputationTransaction::create([
                'giver_id' => Auth::id(),
                'receiver_id' => $user->id,
                'amount' => $validated['amount'],
                'reason' => $validated['reason'] ?? null,
                'ip' => $request->ip(),
            ]);
            $user->increment('reputation', $validated['amount']);
        });

        return back()->with('status', 'Reputation tipped!');
    }
}
