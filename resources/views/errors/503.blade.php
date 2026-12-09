@php
    use Illuminate\Support\Facades\Cache;
@endphp

@extends('layouts.maintenance')

@section('title', '503 - Service Unavailable - ' . config('product.community.name'))
@section('description', config('product.community.name') . ' is temporarily unavailable for maintenance. Please check back soon.')

@section('content')
<div class="min-h-screen bg-zinc-950 flex items-center justify-center py-12 px-4">
    <div class="max-w-2xl mx-auto text-center space-y-8">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-blue-500/20 border border-blue-500/30 rounded-full flex items-center justify-center">
                <span class="material-icons text-blue-400 text-4xl">build</span>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">503</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">Service Unavailable</h2>
            </div>
            
            @php
                $maintenanceData = Cache::get('maintenance_data', []);
                $maintenanceMessage = $maintenanceData['message'] ?? Cache::get('maintenance_message');
                $startedAt = isset($maintenanceData['started_at']) ? \Carbon\Carbon::parse($maintenanceData['started_at']) : null;
                $startedByUser = null;
                $startedBy = 'Admin';
                $isValidAdmin = false;
                $currentUser = null;
                
                if (isset($maintenanceData['started_by_id'])) {
                    $startedByUser = \App\Models\User::find($maintenanceData['started_by_id']);
                    if ($startedByUser) {
                        $startedBy = $startedByUser->name;
                    }
                } else {
                    $startedBy = $maintenanceData['started_by'] ?? 'Admin';
                }
                
                // SECURE: Only show admin controls with valid bypass secret + authenticated admin
                try {
                    $bypassSecret = request()->query('secret') ?: Cache::get('maintenance_secret');
                    $storedSecret = Cache::get('maintenance_secret');
                    $sessionAuth = session()->get('login_web_' . sha1('web'));
                    
                    if ($sessionAuth && ($bypassSecret === $storedSecret)) {
                        $currentUser = \App\Models\User::find($sessionAuth);
                        if ($currentUser && $currentUser->hasRole('Admin')) {
                            $isValidAdmin = true;
                        }
                    }
                } catch (\Exception $e) {
                    $isValidAdmin = false;
                }
            @endphp
            
            @if($maintenanceMessage)
                <p class="text-zinc-400 text-lg">{{ $maintenanceMessage }}</p>
                <p class="text-zinc-500 text-sm">Thank you for your patience while we perform maintenance.</p>
            @else
                <p class="text-zinc-400 text-lg">We're currently performing scheduled maintenance.</p>
                <p class="text-zinc-500 text-sm">Our services will be back online shortly. Thank you for your patience!</p>
            @endif
        </div>

        <!-- Maintenance Information -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-white font-semibold mb-3 flex items-center">
                <span class="material-icons text-blue-400 mr-2">schedule</span>
                Maintenance Details
            </h3>
            <div class="text-zinc-400 text-sm space-y-2 text-left">
                <p>• Scheduled maintenance in progress</p>
                <p>• Improving server performance and stability</p>
                <p>• Updating system components</p>
                <p>• Expected duration: Usually 15-30 minutes</p>
            </div>
        </div>

        <!-- Status Updates -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
            <h4 class="text-white font-medium mb-2 flex items-center">
                <span class="material-icons text-green-400 mr-2">info</span>
                What's being updated?
            </h4>
            <div class="text-zinc-400 text-sm">
                <p>We're working on system improvements to provide you with better performance and new features when we're back online.</p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <button onclick="location.reload()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                    <span class="material-icons mr-2">refresh</span>
                    Check Again
                </button>
                
                <a href="#" onclick="setTimeout(() => location.reload(), 30000); return false;"
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <span class="material-icons mr-2">schedule</span>
                    Auto-refresh in 30s
                </a>
            </div>

            @if($isValidAdmin && $currentUser)
                <div class="pt-4 border-t border-zinc-800">
                    <p class="text-zinc-400 text-sm mb-3 text-center">Admin Emergency Controls ({{ $currentUser->name }}):</p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <button onclick="goToMaintenancePanel()" 
                                class="inline-flex items-center justify-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                            <span class="material-icons mr-2">settings</span>
                            Maintenance Panel
                        </button>
                        
                        <button onclick="disableMaintenanceEmergency()" 
                                class="inline-flex items-center justify-center px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition-colors">
                            <span class="material-icons mr-2">stop</span>
                            Disable Maintenance
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <!-- Maintenance Status Info -->
        <div class="bg-green-500/10 border border-green-500/20 rounded-lg p-4">
            @if($startedAt)
            @php
                $startedAtRomanian = $startedAt->setTimezone('Europe/Bucharest');
            @endphp
            <p class="text-green-400 text-sm font-medium mb-1">
                <span class="material-icons mr-2">schedule</span>
                Maintenance started at: {{ $startedAtRomanian->format('H:i') }} (Romanian Time)
            </p>
            <p class="text-zinc-400 text-xs mb-2">
                Started by: 
                @if($startedByUser)
                    <a href="{{ route('profile.public', ['username' => $startedByUser->name]) }}" class="text-orange-400 hover:text-orange-300 transition-colors">{{ $startedBy }}</a>
                @else
                    {{ $startedBy }}
                @endif
                • Runtime: {{ $startedAtRomanian->diffForHumans(now(), ['syntax' => true, 'parts' => 2]) }}
            </p>
            @else
            <p class="text-green-400 text-sm font-medium mb-1">
                <span class="material-icons mr-2">build</span>
                Maintenance in progress...
            </p>
            @endif
            <p class="text-zinc-400 text-xs">
                We aim to complete maintenance as quickly as possible.
                @if($startedAt && $startedAtRomanian->diffInMinutes(now()) < 30)
                    Expected completion within {{ 30 - (int) $startedAtRomanian->diffInMinutes(now()) }} minutes.
                @endif
            </p>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Auto refresh every 60 seconds
    setTimeout(function() {
        location.reload();
    }, 60000);
    
    // Update the auto-refresh timer display
    let countdown = 30;
    const autoRefreshBtn = document.querySelector('a[onclick*="30000"]');
    if (autoRefreshBtn) {
        const interval = setInterval(() => {
            countdown--;
            if (countdown <= 0) {
                clearInterval(interval);
                location.reload();
            } else {
                autoRefreshBtn.innerHTML = `<span class="material-icons mr-2">schedule</span>Auto-refresh in ${countdown}s`;
            }
        }, 1000);
    }

    // Go to maintenance panel function
    function goToMaintenancePanel() {
        window.location.href = '/admin/maintenance';
    }

    // Emergency disable maintenance function  
    function disableMaintenanceEmergency() {
        if (!confirm('⚠️ EMERGENCY DISABLE\n\nThis will immediately bring the site back online. Are you sure?')) {
            return;
        }
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const maintenanceSecret = document.querySelector('meta[name="maintenance-secret"]')?.getAttribute('content');
        
        if (!csrfToken) {
            alert('❌ CSRF token missing. Redirecting to admin panel...');
            window.location.href = '/admin/maintenance';
            return;
        }
        
        // Try multiple endpoints
        const endpoints = [
            '/admin/maintenance/disable',
            '/admin/system/maintenance/disable'
        ];
        
        async function tryDisable() {
            for (const endpoint of endpoints) {
                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            secret: maintenanceSecret
                        })
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        if (data.success) {
                            alert('✅ Maintenance mode disabled successfully!');
                            setTimeout(() => window.location.href = '/', 1000);
                            return;
                        }
                    }
                } catch (error) {
                    console.error(`Error with endpoint ${endpoint}:`, error);
                }
            }
            
            // Final fallback
            alert('❌ Unable to disable maintenance automatically. Redirecting to admin panel...');
            window.location.href = `/admin/maintenance${maintenanceSecret ? '?secret=' + maintenanceSecret : ''}`;
        }
        
        tryDisable();
    }
</script>
@endpush
@endsection
