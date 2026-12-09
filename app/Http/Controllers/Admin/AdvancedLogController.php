<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdvancedUserLog;
use App\Models\User;
use App\Services\AdvancedLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancedLogController extends Controller
{
    private $logger;

    public function __construct(AdvancedLogger $logger)
    {
        $this->logger = $logger;
    }

    public function index(Request $request)
    {
        $query = AdvancedUserLog::with('user');

        // Filters
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->action_type);
        }

        if ($request->filled('ip_address')) {
            $query->where('ip_address', 'LIKE', '%' . $request->ip_address . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('devtools_only') && $request->devtools_only == '1') {
            $query->where('devtools_detected', true);
        }

        if ($request->filled('suspicious_only') && $request->suspicious_only == '1') {
            $query->where(function($q) {
                $q->where('devtools_detected', true)
                  ->orWhere('action_type', 'like', '%shortcut%')
                  ->orWhere('action_type', 'f12_pressed')
                  ->orWhere('action_type', 'right_click');
            });
        }

        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }

        $logs = $query->latest()->paginate(50);

        // Get filter options
        $users = User::orderBy('name')->get(['id', 'name']);
        $actionTypes = AdvancedUserLog::distinct()->pluck('action_type')->sort();
        $countries = AdvancedUserLog::whereNotNull('country')->distinct()->pluck('country')->sort();

        // Statistics
        $stats = $this->getStatistics($request);

        return view('admin.advanced-logs.index', compact(
            'logs', 'users', 'actionTypes', 'countries', 'stats'
        ));
    }

    public function show(AdvancedUserLog $log)
    {
        $log->load('user');
        
        // Get related logs from same session
        $relatedLogs = AdvancedUserLog::where('session_id', $log->session_id)
            ->where('id', '!=', $log->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.advanced-logs.show', compact('log', 'relatedLogs'));
    }

    public function suspicious(Request $request)
    {
        $query = AdvancedUserLog::with('user')
            ->where(function($q) {
                $q->where('devtools_detected', true)
                  ->orWhere('action_type', 'devtools_detected')
                  ->orWhere('action_type', 'devtools_shortcut_attempt')
                  ->orWhere('action_type', 'f12_pressed');
            });

        if ($request->filled('hours')) {
            $query->where('created_at', '>=', now()->subHours($request->hours));
        } else {
            $query->where('created_at', '>=', now()->subHours(24));
        }

        $suspiciousLogs = $query->latest()->paginate(50);

        return view('admin.advanced-logs.suspicious', compact('suspiciousLogs'));
    }

    public function dashboard()
    {
        $stats = [
            'total_logs_today' => AdvancedUserLog::whereDate('created_at', today())->count(),
            'unique_users_today' => AdvancedUserLog::whereDate('created_at', today())->distinct('user_id')->count('user_id'),
            'devtools_detections_today' => AdvancedUserLog::whereDate('created_at', today())->where('devtools_detected', true)->count(),
            'suspicious_activities_today' => AdvancedUserLog::whereDate('created_at', today())
                ->whereIn('action_type', ['devtools_detected', 'devtools_shortcut_attempt', 'f12_pressed'])
                ->count(),
        ];

        // Recent suspicious activities
        $recentSuspicious = AdvancedUserLog::with('user')
            ->where('devtools_detected', true)
            ->orWhereIn('action_type', ['devtools_detected', 'devtools_shortcut_attempt', 'f12_pressed'])
            ->latest()
            ->limit(10)
            ->get();

        // Top action types today
        $topActions = AdvancedUserLog::whereDate('created_at', today())
            ->select('action_type', DB::raw('count(*) as count'))
            ->groupBy('action_type')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        // Active users (last hour)
        $activeUsers = AdvancedUserLog::with('user')
            ->where('created_at', '>=', now()->subHour())
            ->distinct('user_id')
            ->get()
            ->pluck('user')
            ->filter()
            ->unique('id');

        return view('admin.advanced-logs.dashboard', compact(
            'stats', 'recentSuspicious', 'topActions', 'activeUsers'
        ));
    }

    public function userActivity(Request $request, $userId)
    {
        $user = User::findOrFail($userId);
        
        $days = $request->get('days', 7);
        $logs = AdvancedUserLog::where('user_id', $userId)
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->paginate(100);

        $summary = $this->logger->getUserActivitySummary($userId, $days);

        return view('admin.advanced-logs.user-activity', compact('user', 'logs', 'summary', 'days'));
    }

    public function export(Request $request)
    {
        $query = AdvancedUserLog::with('user');

        // Apply same filters as index
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->action_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->latest()->limit(10000)->get();

        $csv = "ID,User,Action Type,Description,IP Address,User Agent,URL,Created At,DevTools Detected,Country,City\n";

        foreach ($logs as $log) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $log->id,
                $log->user ? $log->user->name : 'N/A',
                $log->action_type,
                str_replace(['"', ',', "\n"], ['""', ';', ' '], $log->action_description ?? ''),
                $log->ip_address,
                str_replace(['"', ','], ['""', ';'], $log->user_agent ?? ''),
                $log->url ?? '',
                $log->created_at->format('Y-m-d H:i:s'),
                $log->devtools_detected ? 'Yes' : 'No',
                $log->country ?? '',
                $log->city ?? ''
            );
        }

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="advanced-logs-' . date('Y-m-d') . '.csv"');
    }

    private function getStatistics($request)
    {
        $baseQuery = AdvancedUserLog::query();

        // Apply date filter for stats
        if ($request->filled('date_from')) {
            $baseQuery->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $baseQuery->whereDate('created_at', '<=', $request->date_to);
        } else {
            // Default to last 7 days
            $baseQuery->where('created_at', '>=', now()->subDays(7));
        }

        return [
            'total_logs' => (clone $baseQuery)->count(),
            'unique_users' => (clone $baseQuery)->distinct('user_id')->count('user_id'),
            'unique_ips' => (clone $baseQuery)->distinct('ip_address')->count('ip_address'),
            'devtools_detections' => (clone $baseQuery)->where('devtools_detected', true)->count(),
            'top_actions' => (clone $baseQuery)->select('action_type', DB::raw('count(*) as count'))
                ->groupBy('action_type')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get(),
            'top_countries' => (clone $baseQuery)->whereNotNull('country')
                ->select('country', DB::raw('count(*) as count'))
                ->groupBy('country')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get(),
            'hourly_activity' => (clone $baseQuery)->select(
                    DB::raw('HOUR(created_at) as hour'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('hour')
                ->orderBy('hour')
                ->get(),
        ];
    }
}
