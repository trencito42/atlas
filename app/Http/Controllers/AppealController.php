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
                
                // For server ban (requires SourceBans++ API)
                if ($appeal->appeal_type === 'server' && $appeal->server_id && $appeal->sb_bid) {
                    $this->unbannFromSourceBans($appeal);
                }
                
                // Send notification to the user
                $user->notify(new \App\Notifications\AppealStatusChanged($appeal));
            }
        } else if ($data['status'] === 'denied' && $appeal->user) {
            // Send notification about denied appeal
            $appeal->user->notify(new \App\Notifications\AppealStatusChanged($appeal));
        }

        return redirect()->route('appeals.admin.index')->with('status', 'Appeal updated.');
    }
    
    /**
     * Attempt to unban a user from SourceBans++
     */
    private function unbannFromSourceBans(UnbanAppeal $appeal)
    {
        try {
            $server = \App\Models\Server::find($appeal->server_id);
            if (!$server || !$appeal->sb_bid) {
                return false;
            }
            
            // If we have server-specific SourceBans credentials
            if ($server->sb_db_host && $server->sb_db_database) {
                $connection = [
                    'host' => $server->sb_db_host,
                    'port' => $server->sb_db_port ?: 3306,
                    'database' => $server->sb_db_database,
                    'username' => $server->sb_db_username,
                    'password' => $server->sb_db_password,
                    'prefix' => $server->sb_db_prefix ?: '',
                ];
                
                // Connect to SourceBans database using PDO
                $dsn = "mysql:host={$connection['host']};port={$connection['port']};dbname={$connection['database']}";
                $pdo = new \PDO($dsn, $connection['username'], $connection['password']);
                
                // Update the ban to be unbanned
                $stmt = $pdo->prepare("UPDATE {$connection['prefix']}bans SET 
                    RemovedBy = ?, 
                    RemoveType = 'U', 
                    RemovedOn = UNIX_TIMESTAMP(), 
                    ureason = ? 
                    WHERE bid = ?");
                
                $reviewer = Auth::user()->name;
                $reason = "Appeal #{$appeal->id} approved by {$reviewer}";
                
                $stmt->execute([$reviewer, $reason, $appeal->sb_bid]);
                
                return true;
            }
            
            // Alternatively, if using API-based approach
            if (config('services.sourcebans.api_url') && config('services.sourcebans.api_key')) {
                // Implement API call to SourceBans here
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to unban from SourceBans', [
                'error' => $e->getMessage(),
                'appeal_id' => $appeal->id,
                'sb_bid' => $appeal->sb_bid
            ]);
        }
        
        return false;
    }
}

