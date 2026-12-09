<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class SteamController extends Controller
{
    /**
     * Redirect to Steam authentication
     */
    public function redirectToSteam(Request $request)
    {
        // Store session flag for linking if user is already logged in
        if (Auth::check()) {
            session(['steam_linking' => true]);
        }
        
        // Directly redirect to Steam
        return Socialite::driver('steam')->redirect();
    }

    /**
     * Handle Steam authentication callback
     */
    public function handleSteamCallback(Request $request)
    {
        try {
            // Log the callback for debugging
            \Log::info('Steam callback received', [
                'host' => $request->getHost(),
                'url' => $request->fullUrl(),
                'headers' => $request->headers->all()
            ]);
            
            $steamUser = Socialite::driver('steam')->user();
            
            // Log the Steam user info
            \Log::info('Steam user authenticated', [
                'id' => $steamUser->getId(),
                'nickname' => $steamUser->getNickname()
            ]);
            
            // Look for existing user with this Steam ID
            $user = User::where('steam_id', $steamUser->getId())->first();
            
            if ($user) {
                // Update existing user's Steam info
                $user->update([
                    'steam_avatar' => $steamUser->getAvatar(),
                    'steam_username' => $steamUser->getNickname(),
                    'steam_profile_url' => $steamUser->profileUrl ?? null,
                ]);
                
                // If someone else is already logged in but trying to link this Steam account
                if (Auth::check() && Auth::id() !== $user->id) {
                    return redirect()->route('profile.edit')->withErrors(['steam' => 'This Steam account is already linked to another user.']);
                }
            } else {
                // Check if user is already logged in (linking Steam account)
                if (Auth::check()) {
                    $user = Auth::user();
                    
                    // Check if user already has a Steam account linked
                    if ($user->steam_id) {
                        return redirect()->route('profile.edit')->withErrors(['steam' => 'You already have a Steam account linked.']);
                    }
                    
                    $user->update([
                        'steam_id' => $steamUser->getId(),
                        'steam_avatar' => $steamUser->getAvatar(),
                        'steam_username' => $steamUser->getNickname(),
                        'steam_profile_url' => $steamUser->profileUrl ?? null,
                    ]);
                    
                    // Check for Steam linking achievement
                    $this->checkSteamLinkingAchievement($user);
                    
                    return redirect()->route('profile.edit')->with('status', 'Steam account linked successfully!');
                } else {
                    // Create new user with Steam account
                    $user = User::create([
                        'name' => \App\Support\Username::fromExternal($steamUser->getNickname(), 'steam_' . substr((string) $steamUser->getId(), -6)),
                        'email' => null, // Steam doesn't provide email
                        'steam_id' => $steamUser->getId(),
                        'steam_avatar' => $steamUser->getAvatar(),
                        'steam_username' => $steamUser->getNickname(),
                        'steam_profile_url' => $steamUser->profileUrl ?? null,
                        'password' => null, // No password needed for Steam auth
                    ]);

                    // Assign default Member role/group for Steam-created users
                    try {
                        if (method_exists($user, 'assignRole')) {
                            $user->assignRole('Member');
                        }
                        $memberGroup = \App\Models\Group::where('name', 'Member')->first();
                        if ($memberGroup) {
                            $user->groups()->sync([$memberGroup->id]);
                        }
                    } catch (\Throwable $e) {
                        \Log::warning('Failed to assign default member role/group to Steam user: ' . $e->getMessage());
                    }
                    
                    // Check for Steam linking achievement for new users too
                    $this->checkSteamLinkingAchievement($user);
                }
            }
            
            // Log the user in if not already logged in
            if (!Auth::check()) {
                Auth::login($user);
                return redirect()->intended('/')->with('status', 'Successfully logged in with Steam!');
            }
            
            return redirect()->route('profile.edit')->with('status', 'Steam account linked successfully!');
            
        } catch (\Exception $e) {
            // Enhanced error logging
            \Log::error('Steam authentication failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'host' => $request->getHost(),
                'url' => $request->fullUrl(),
                'headers' => $request->headers->all()
            ]);
            
            if (Auth::check()) {
                return redirect()->route('profile.edit')->withErrors(['steam' => 'Steam authentication failed: ' . $e->getMessage()]);
            }
            
            return redirect('/login')->with('error', 'Steam authentication failed. Please try again later.');
        }
    }

    /**
     * Unlink Steam account from current user
     */
    public function unlinkSteam(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->email && !$user->password) {
            return back()->with('error', 'Cannot unlink Steam account. Please set an email and password first.');
        }
        
        $user->update([
            'steam_id' => null,
            'steam_avatar' => null,
            'steam_username' => null,
            'steam_profile_url' => null,
        ]);
        
        return back()->with('status', 'Steam account unlinked successfully.');
    }
    
    /**
     * Check and award Steam linking achievement
     */
    private function checkSteamLinkingAchievement($user)
    {
        try {
            // Find the Steam linking achievement
            $achievement = \App\Models\Achievement::where('name', 'Steam Connected')->first();
            
            if (!$achievement) {
                // Create the achievement if it doesn't exist
                $achievement = \App\Models\Achievement::create([
                    'name' => 'Steam Connected',
                    'description' => 'Connected your Steam account to your profile',
                    'icon' => 'steam',
                    'criteria' => json_encode([
                        'type' => 'steam_linked',
                        'required' => true
                    ]),
                    'points' => 10,
                    'type' => 'automatic',
                    'is_active' => true,
                ]);
            }
            
            // Check if user already has this achievement
            if (!$user->achievements()->where('achievement_id', $achievement->id)->exists()) {
                // Award the achievement
                $user->achievements()->attach($achievement->id, [
                    'awarded_at' => now(),
                ]);
                
                // Optionally notify the user
                try {
                    $user->notify(new \App\Notifications\AchievementEarned($achievement));
                } catch (\Throwable $e) {
                    // Ignore notification failures
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Failed to check Steam linking achievement: ' . $e->getMessage());
        }
    }

}
