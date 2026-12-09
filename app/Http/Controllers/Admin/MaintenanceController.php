<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Carbon\Carbon;

class MaintenanceController extends Controller
{
    public function index()
    {
        $maintenanceData = Cache::get('maintenance_data', []);
        $isInMaintenance = app()->isDownForMaintenance();
        $secret = Cache::get('maintenance_secret');
        
        return view('admin.maintenance.index', compact('maintenanceData', 'isInMaintenance', 'secret'));
    }

    public function enable(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string|max:500',
            'duration' => 'required|integer|min:5|max:1440', // 5 minutes to 24 hours
            'bypass_ips' => 'nullable|string',
            'auto_disable' => 'boolean',
        ]);

        // Generate secret for admin access
        $secret = Str::random(32);
        
        // Store maintenance info
        $maintenanceData = [
            'message' => $request->message,
            'started_at' => now()->toISOString(),
            'started_by_id' => auth()->user()->id ?? null,
            'started_by' => auth()->user()->name ?? 'Admin',
            'duration_minutes' => $request->duration,
            'expected_end' => now()->addMinutes($request->duration)->toISOString(),
            'auto_disable' => $request->boolean('auto_disable'),
        ];
        
        Cache::put('maintenance_data', $maintenanceData, now()->addHours(25));
        Cache::put('maintenance_secret', $secret, now()->addHours(25));
        
        // Update setting
        Setting::updateOrCreate(
            ['key' => 'maintenance_mode'],
            ['value' => '1']
        );

        // Put the app in maintenance mode
        $downOptions = [
            '--render' => 'errors::503',
            '--retry' => 300, // 5 minutes
            '--refresh' => 30,
            '--secret' => $secret,
            '--status' => 503
        ];

        Artisan::call('down', $downOptions);

        // Schedule auto-disable if requested
        if ($request->boolean('auto_disable')) {
            // This would need a job scheduler, for now we'll just store the info
        }

        $bypassUrl = config('app.url') . '/' . $secret;
        
        return response()->json([
            'success' => true,
            'message' => 'Maintenance mode enabled successfully',
            'secret' => $secret,
            'bypass_url' => $bypassUrl,
            'maintenance_data' => $maintenanceData
        ]);
    }

    public function disable(Request $request)
    {
        // Clear maintenance data
        Cache::forget('maintenance_data');
        Cache::forget('maintenance_secret');
        
        // Update setting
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

    public function emergencyDisable(Request $request)
    {
        try {
            // Verify user is admin (additional security check)
            if (!auth()->check() || !auth()->user()->hasRole('Admin')) {
                return redirect('/')->with('error', 'Unauthorized access');
            }

            // Clear maintenance data
            Cache::forget('maintenance_data');
            Cache::forget('maintenance_secret');
            
            // Update setting
            Setting::updateOrCreate(
                ['key' => 'maintenance_mode'],
                ['value' => '0']
            );
            
            // Disable maintenance mode
            Artisan::call('up');
            
            // Redirect to home with success message
            return redirect('/')->with('success', 'Maintenance mode disabled successfully via emergency method');
            
        } catch (\Exception $e) {
            \Log::error('Emergency disable maintenance failed: ' . $e->getMessage());
            return redirect('/admin/maintenance')->with('error', 'Failed to disable maintenance mode: ' . $e->getMessage());
        }
    }

    public function status()
    {
        $maintenanceData = Cache::get('maintenance_data', []);
        $isInMaintenance = app()->isDownForMaintenance();
        $secret = Cache::get('maintenance_secret');
        
        $status = [
            'is_active' => $isInMaintenance,
            'data' => $maintenanceData,
            'secret' => $secret,
            'bypass_url' => $secret ? config('app.url') . '/' . $secret : null,
        ];

        if (!empty($maintenanceData)) {
            $startedAt = Carbon::parse($maintenanceData['started_at'])->setTimezone('Europe/Bucharest');
            $status['runtime'] = $startedAt->diffForHumans(['syntax' => true, 'parts' => 2]);
            $status['runtime_minutes'] = $startedAt->diffInMinutes();
            $status['started_at_formatted'] = $startedAt->format('H:i') . ' (Romanian Time)';
            
            if (isset($maintenanceData['expected_end'])) {
                $expectedEnd = Carbon::parse($maintenanceData['expected_end'])->setTimezone('Europe/Bucharest');
                $status['time_remaining'] = $expectedEnd->isPast() ? 'Overdue' : $expectedEnd->diffForHumans(['syntax' => true]);
                $status['expected_end_formatted'] = $expectedEnd->format('H:i') . ' (Romanian Time)';
            }
        }
        
        return response()->json($status);
    }

    public function extend(Request $request)
    {
        $request->validate([
            'minutes' => 'required|integer|min:5|max:240'
        ]);

        $maintenanceData = Cache::get('maintenance_data', []);
        
        if (!empty($maintenanceData)) {
            $currentEnd = Carbon::parse($maintenanceData['expected_end'] ?? $maintenanceData['started_at']);
            $newEnd = $currentEnd->addMinutes($request->minutes);
            
            $maintenanceData['expected_end'] = $newEnd->toISOString();
            $maintenanceData['duration_minutes'] += $request->minutes;
            
            Cache::put('maintenance_data', $maintenanceData, now()->addHours(25));
            
            return response()->json([
                'success' => true,
                'message' => "Maintenance extended by {$request->minutes} minutes",
                'new_end' => $newEnd->format('H:i T')
            ]);
        }
        
        return response()->json(['success' => false, 'message' => 'No active maintenance found'], 400);
    }
}