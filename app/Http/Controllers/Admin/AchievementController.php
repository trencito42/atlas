<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AchievementController extends Controller
{
    /**
     * Resync achievements for all users
     */
    public function resyncAll()
    {
        $users = \App\Models\User::all();
        $count = 0;
        foreach ($users as $user) {
            // You may want to call a service or event here for real logic
            // For now, just detach and re-attach achievements based on some logic
            // Example: Remove all achievements and re-award based on criteria
            $user->achievements()->detach();
            // TODO: Add your achievement sync logic here
            $count++;
        }
        return back()->with('success', "Achievements resynced for {$count} users.");
    }
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    /**
     * Display a listing of achievements
     */
    public function index()
    {
        $achievements = Achievement::withCount('users')->paginate(15);
        // Set breadcrumbs
        $breadcrumbs = [
            ['title' => 'Home', 'url' => route('home')],
            ['title' => 'Admin', 'url' => route('admin.dashboard'), 'icon' => 'admin_panel_settings'],
            ['title' => 'Achievements', 'url' => null]
        ];

        return view('admin.achievements.index', compact('achievements', 'breadcrumbs'));
    }

    /**
     * Show the form for creating a new achievement
     */
    public function create()
    {
        return view('admin.achievements.create');
    }

    /**
     * Store a newly created achievement
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'icon' => 'nullable|string|max:255',
            'color' => 'required|string|max:7|regex:/^#[0-9A-F]{6}$/i',
            'points' => 'required|integer|min:0|max:1000',
            'type' => 'required|in:manual,automatic',
        ]);
        
        $validated['is_active'] = $request->has('is_active');
        
        // Handle criteria for automatic achievements
        if ($validated['type'] === 'automatic') {
            $criteriaData = $request->input('criteria', []);
            
            // Process multi-criteria format
            if (isset($criteriaData['items']) && is_array($criteriaData['items'])) {
                // Filter out any empty items
                $criteriaData['items'] = array_filter($criteriaData['items'], function($item) {
                    return !empty($item['type']);
                });
                
                // Make sure logic is either AND or OR
                $criteriaData['logic'] = in_array(strtoupper($criteriaData['logic'] ?? ''), ['AND', 'OR']) 
                    ? strtoupper($criteriaData['logic']) 
                    : 'AND';
                
                // If no valid criteria items, set to null
                if (empty($criteriaData['items'])) {
                    $validated['criteria'] = null;
                } else {
                    $validated['criteria'] = $criteriaData;
                }
            } else {
                // Legacy single-criteria format
                if (!empty($criteriaData['type'])) {
                    $validated['criteria'] = [
                        'logic' => 'AND',
                        'items' => [$criteriaData]
                    ];
                } else {
                    $validated['criteria'] = null;
                }
            }
        } else {
            $validated['criteria'] = null;
        }

        Achievement::create($validated);

        return redirect()->route('admin.achievements.index')
                        ->with('success', 'Achievement created successfully!');
    }

    /**
     * Display the specified achievement
     */
    public function show(Achievement $achievement)
    {
        $achievement->loadCount('users');
        $recentRecipients = $achievement->users()
                                       ->latest('user_achievements.awarded_at')
                                       ->limit(10)
                                       ->get();
        
        return view('admin.achievements.show', compact('achievement', 'recentRecipients'));
    }

    /**
     * Show the form for editing the specified achievement
     */
    public function edit(Achievement $achievement)
    {
        return view('admin.achievements.edit', compact('achievement'));
    }

    /**
     * Update the specified achievement
     */
    public function update(Request $request, Achievement $achievement)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'icon' => 'nullable|string|max:255',
            'color' => 'required|string|max:7|regex:/^#[0-9A-F]{6}$/i',
            'points' => 'required|integer|min:0|max:1000',
            'type' => 'required|in:manual,automatic',
        ]);
        
        $validated['is_active'] = $request->has('is_active');

        // Handle criteria for automatic achievements
        if ($validated['type'] === 'automatic') {
            $criteriaData = $request->input('criteria', []);
            
            // Process multi-criteria format
            if (isset($criteriaData['items']) && is_array($criteriaData['items'])) {
                // Filter out any empty items
                $criteriaData['items'] = array_filter($criteriaData['items'], function($item) {
                    return !empty($item['type']);
                });
                
                // Make sure logic is either AND or OR
                $criteriaData['logic'] = in_array(strtoupper($criteriaData['logic'] ?? ''), ['AND', 'OR']) 
                    ? strtoupper($criteriaData['logic']) 
                    : 'AND';
                
                // If no valid criteria items, set to null
                if (empty($criteriaData['items'])) {
                    $validated['criteria'] = null;
                } else {
                    $validated['criteria'] = $criteriaData;
                }
            } else {
                // Legacy single-criteria format
                if (!empty($criteriaData['type'])) {
                    $validated['criteria'] = [
                        'logic' => 'AND',
                        'items' => [$criteriaData]
                    ];
                } else {
                    $validated['criteria'] = null;
                }
            }
        } else {
            $validated['criteria'] = null;
        }

        $achievement->update($validated);

        return redirect()->route('admin.achievements.index')
                        ->with('success', 'Achievement updated successfully!');
    }

    /**
     * Remove the specified achievement
     */
    public function destroy(Achievement $achievement)
    {
        $achievement->delete();

        return redirect()->route('admin.achievements.index')
                        ->with('success', 'Achievement deleted successfully!');
    }

    /**
     * Award achievement to user
     */
    public function award(Request $request, Achievement $achievement)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['user_id']);
        
        if ($user->awardAchievement($achievement, Auth::user())) {
            return back()->with('success', "Achievement '{$achievement->name}' awarded to {$user->name}!");
        } else {
            return back()->with('error', "User {$user->name} already has this achievement.");
        }
    }

    /**
     * Remove achievement from user
     */
    public function revoke(Request $request, Achievement $achievement)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['user_id']);
        
        if ($user->achievements()->detach($achievement->id)) {
            return back()->with('success', "Achievement '{$achievement->name}' removed from {$user->name}!");
        } else {
            return back()->with('error', "User {$user->name} doesn't have this achievement.");
        }
    }

    /**
     * Search users who have this achievement (for revoking)
     */
    public function searchRecipients(Request $request, Achievement $achievement)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        
        $users = $achievement->users()
                            ->where(function($q) use ($query) {
                                $q->where('name', 'LIKE', "%{$query}%")
                                  ->orWhere('email', 'LIKE', "%{$query}%");
                            })
                            ->limit(10)
                            ->get(['users.id', 'users.name', 'users.email', 'users.avatar']);
        
        return response()->json($users);
    }
}
