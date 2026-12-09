<?php

namespace App\Http\Controllers;

use App\Models\UnbanAppeal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppealController extends Controller
{
    public function __construct()
    {
        // Apply auth middleware to all methods except those defined in except()
        $this->middleware('auth');
    }

    public function index()
    {
        $appeals = UnbanAppeal::where('user_id', Auth::id())->latest()->paginate(10);
        return view('appeals.index', compact('appeals'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $sb_bid = $request->query('bid');
        
        // Get list of servers for server ban appeals
        $servers = \App\Models\Server::orderBy('name')->get(['id', 'name']);
        
        return view('appeals.create', compact('sb_bid', 'user', 'servers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sb_bid' => 'nullable|integer',
            'reason' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
            'appeal_type' => 'required|in:site,server',
            'server_id' => 'nullable|required_if:appeal_type,server|integer|exists:servers,id',
        ]);

        $appeal = UnbanAppeal::create([
            'user_id' => Auth::id(),
            'steam_id' => Auth::user()->steam_id,
            'sb_bid' => $data['sb_bid'] ?? null,
            'reason' => $data['reason'] ?? null,
            'message' => $data['message'],
            'appeal_type' => $data['appeal_type'],
            'server_id' => $data['server_id'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('appeals.index')->with('status', 'Appeal submitted. Our staff will review it.');
    }

    // Admin views
    public function adminIndex()
    {
        $this->middleware(['auth','role:Admin|Moderator']);
        $appeals = UnbanAppeal::latest()->paginate(20);
        return view('appeals.admin_index', compact('appeals'));
    }

    public function show(UnbanAppeal $appeal)
    {
        // Check if the user has permission to view this appeal
        if (!Auth::user()->hasRole(['Admin','Moderator']) && $appeal->user_id !== Auth::id()) {
            abort(403);
        }
        return view('appeals.show', compact('appeal'));
    }

    public function updateStatus(Request $request, UnbanAppeal $appeal)
    {
        // Check if user has permission to update appeal status
        if (!Auth::user()->hasRole(['Admin','Moderator'])) {
            abort(403);
        }
        
        $data = $request->validate([
            'status' => 'required|in:approved,denied',
        ]);
        
        $appeal->status = $data['status'];
        $appeal->reviewed_by = Auth::id();
        $appeal->reviewed_at = now();
        $appeal->save();

        // Auto-unban user if appeal is approved
        if ($data['status'] === 'approved') {
            $user = $appeal->user;
            if ($user) {
                // For site ban
                if ($appeal->appeal_type === 'site') {
                    $user->site_banned_at = null;
                    $user->site_banned_until = null;
                    $user->site_banned_by = null;
                    $user->ban_reason = null;
                    $user->save();
                }

                // Modules lift the bans they manage (e.g. gaming.sourcebans).
                event(new \App\Events\AppealApproved($appeal, Auth::user()));
                
                // Send notification to the user
                $user->notify(new \App\Notifications\AppealStatusChanged($appeal));
            }
        } else if ($data['status'] === 'denied' && $appeal->user) {
            // Send notification about denied appeal
            $appeal->user->notify(new \App\Notifications\AppealStatusChanged($appeal));
        }

        return redirect()->route('appeals.admin.index')->with('status', 'Appeal updated.');
    }
}

