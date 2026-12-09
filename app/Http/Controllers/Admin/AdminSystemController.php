<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MailLog;
use App\Models\Setting;
use App\Models\Server;
use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class AdminSystemController extends Controller
{
    public function logs(Request $request)
    {
        $query = AuditLog::with('user')
            ->when($request->user_id, function($q) use ($request) {
                return $q->where('actor_id', $request->user_id);
            })
            ->when($request->event, function($q) use ($request) {
                return $q->where('action', $request->event);
            })
            ->when($request->type, function($q) use ($request) {
                return $q->where('target_type', $request->type);
            })
            ->when($request->from_date, function($q) use ($request) {
                return $q->whereDate('created_at', '>=', $request->from_date);
            })
            ->when($request->to_date, function($q) use ($request) {
                return $q->whereDate('created_at', '<=', $request->to_date);
            });

        $logs = $query->latest()->paginate(50);
        $users = User::orderBy('name')->get(['id', 'name']);
        $eventTypes = AuditLog::distinct()->pluck('action');
        $auditableTypes = AuditLog::distinct()->pluck('target_type');

        return view('admin.system.logs', compact('logs', 'users', 'eventTypes', 'auditableTypes'));
    }

    public function mailLogs(Request $request)
    {
        $query = MailLog::query()
            ->when($request->status, function($q) use ($request) {
                return $q->where('status', $request->status);
            })
            ->when($request->email, function($q) use ($request) {
                return $q->where('to_email', 'like', '%' . $request->email . '%')
                    ->orWhere('from_email', 'like', '%' . $request->email . '%');
            })
            ->when($request->from_date, function($q) use ($request) {
                return $q->whereDate('created_at', '>=', $request->from_date);
            })
            ->when($request->to_date, function($q) use ($request) {
                return $q->whereDate('created_at', '<=', $request->to_date);
            });

        $mailLogs = $query->latest()->paginate(50);
        return view('admin.system.mail-logs', compact('mailLogs'));
    }

    /**
     * Return a JSON representation of a single mail log for previewing in the admin UI.
     */
    public function mailLogShow($id)
    {
        $log = MailLog::findOrFail($id);
        return response()->json($log);
    }

    public function settings()
    {
        $settings = Setting::all()->groupBy('group');
        return view('admin.system.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable|string',
        ]);

        foreach ($validated['settings'] as $settingData) {
            Setting::updateOrCreate(
                ['key' => $settingData['key']],
                ['value' => $settingData['value'] ?? null]
            );
        }

        // Handle maintenance mode
        $maintenanceMode = $request->input('settings.7.value', '0');
        if ($maintenanceMode === '1') {
            $maintenanceMessage = $request->input('settings.8.value');
            
            // Store maintenance info in cache for display
            $maintenanceData = [
                'message' => $maintenanceMessage,
                'started_at' => now()->setTimezone('Europe/Bucharest')->toISOString(),
                'started_by' => auth()->user()->name ?? 'Admin'
            ];
            Cache::put('maintenance_data', $maintenanceData, now()->addHours(24));
            
            // Generate secret for admin access
            $secret = Str::random(32);
            Cache::put('maintenance_secret', $secret, now()->addHours(24));
            
            // Put the app in maintenance mode with admin bypass
            Artisan::call('down', [
                '--render' => 'errors::503',
                '--retry' => 60,
                '--refresh' => 30,
                '--secret' => $secret,
                '--status' => 503
            ]);
            
            // Store the bypass URL for admin
            $bypassUrl = config('app.url') . '/' . $secret;
            session()->flash('maintenance_secret', $secret);
            session()->flash('maintenance_bypass_url', $bypassUrl);
            
        } else {
            // Clear maintenance data and bring app back up
            Cache::forget('maintenance_data');
            Cache::forget('maintenance_message'); // Legacy cleanup
            Cache::forget('maintenance_secret');
            Artisan::call('up');
        }

        // Clear settings cache
        $this->flushCacheWithFallback(['settings']);
        
        return back()->with('success', 'Settings updated successfully.');
    }

    public function sync()
    {
        // Sync servers
        $servers = Server::all();
        foreach ($servers as $server) {
            try {
                $server->updateStatus();
            } catch (\Exception $e) {
                // Log error but continue with other servers
                \Log::error("Error syncing server {$server->id}: " . $e->getMessage());
            }
        }

        // Sync posts counts
        Topic::chunk(100, function ($topics) {
            foreach ($topics as $topic) {
                $topic->update([
                    'replies_count' => $topic->posts()->count() - 1 // Subtract initial post
                ]);
            }
        });

        // Update user stats
        User::chunk(100, function ($users) {
            foreach ($users as $user) {
                $user->update([
                    'posts_count' => $user->posts()->count(),
                    'topics_count' => $user->topics()->count()
                ]);
            }
        });

        // Clear caches
        $this->flushCacheWithFallback(['servers', 'forums', 'users']);

        return back()->with('success', 'System sync completed successfully.');
    }

    /**
     * Emergency disable maintenance mode
     */
    public function disableMaintenance(Request $request)
    {
        // Clear maintenance data and bring app back up
        Cache::forget('maintenance_data');
        Cache::forget('maintenance_message'); // Legacy cleanup
        Cache::forget('maintenance_secret');
        
        // Update the setting
        Setting::updateOrCreate(
            ['key' => 'maintenance_mode'],
            ['value' => '0']
        );
        
        Artisan::call('up');
        
        return response()->json([
            'success' => true,
            'message' => 'Maintenance mode disabled successfully'
        ]);
    }

    /**
     * Flush cache with fallback for drivers that don't support tagging
     */
    private function flushCacheWithFallback(array $tags = [])
    {
        try {
            if (empty($tags)) {
                Cache::flush();
            } else {
                Cache::tags($tags)->flush();
            }
        } catch (\BadMethodCallException $e) {
            // Fallback for cache drivers that don't support tagging (like file, database)
            Cache::flush();
        }
    }
}