@extends('admin.layouts.app')

@section('title', 'Maintenance Mode Management')

@section('content')
<div class="min-h-screen bg-zinc-950 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Maintenance Mode</h1>
                    <p class="text-zinc-400 mt-2">Manage site maintenance and downtime</p>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div id="status-indicator" class="flex items-center space-x-2">
                        <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
                        <span class="text-green-400 font-medium">Site Online</span>
                    </div>
                    
                    <button onclick="refreshStatus()" class="px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg transition-colors">
                        <span class="material-icons mr-2">refresh</span>
                        Refresh
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Current Status Panel -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-white flex items-center">
                        <span class="material-icons mr-2">info</span>
                        Current Status
                    </h2>
                    <div id="auto-refresh-toggle" class="flex items-center space-x-2">
                        <input type="checkbox" id="autoRefresh" checked class="rounded border-zinc-700 bg-zinc-800 text-orange-500">
                        <label for="autoRefresh" class="text-sm text-zinc-400">Auto-refresh</label>
                    </div>
                </div>

                <div id="status-panel">
                    @if($isInMaintenance)
                        <!-- Maintenance Active -->
                        <div class="bg-red-500/10 border border-red-500/30 rounded-lg p-4 mb-4">
                            <div class="flex items-start">
                                <span class="material-icons text-red-400 mr-3 mt-0.5">warning</span>
                                <div class="flex-1">
                                    <h3 class="font-semibold text-red-400 mb-2">🚨 Maintenance Mode Active</h3>
                                    @if(!empty($maintenanceData))
                                        <div class="space-y-2 text-sm">
                                            @if(isset($maintenanceData['message']))
                                                <p class="text-red-200">
                                                    <strong>Message:</strong> {{ $maintenanceData['message'] }}
                                                </p>
                                            @endif
                                            @if(isset($maintenanceData['started_at']))
                                                @php
                                                    $startedAt = \Carbon\Carbon::parse($maintenanceData['started_at'])->setTimezone('Europe/Bucharest');
                                                @endphp
                                                <p class="text-red-200">
                                                    <strong>Started:</strong> {{ $startedAt->format('H:i') }} (Romanian Time)
                                                    • Runtime: {{ $startedAt->diffForHumans(['syntax' => true, 'parts' => 2]) }}
                                                </p>
                                            @endif
                                            @if(isset($maintenanceData['started_by']))
                                                <p class="text-red-200">
                                                    <strong>Started by:</strong> {{ $maintenanceData['started_by'] }}
                                                </p>
                                            @endif
                                            @if(isset($maintenanceData['expected_end']))
                                                @php
                                                    $expectedEnd = \Carbon\Carbon::parse($maintenanceData['expected_end'])->setTimezone('Europe/Bucharest');
                                                @endphp
                                                <p class="text-red-200">
                                                    <strong>Expected end:</strong> {{ $expectedEnd->format('H:i') }} (Romanian Time)
                                                    @if($expectedEnd->isPast())
                                                        <span class="text-yellow-400">(Overdue by {{ $expectedEnd->diffForHumans(['syntax' => true]) }})</span>
                                                    @else
                                                        <span class="text-green-400">({{ $expectedEnd->diffForHumans(['syntax' => true]) }})</span>
                                                    @endif
                                                </p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Bypass URL -->
                        @if($secret)
                        <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-lg p-4 mb-4">
                            <h4 class="font-semibold text-yellow-400 mb-2">🔑 Admin Bypass URL</h4>
                            <div class="bg-zinc-800 border border-zinc-700 rounded p-3">
                                <div class="flex items-center space-x-2">
                                    <input type="text" value="{{ config('app.url') }}/{{ $secret }}" 
                                           class="flex-1 bg-zinc-900 border border-zinc-600 text-white text-sm rounded px-3 py-2 font-mono" 
                                           id="bypassUrl" readonly>
                                    <button type="button" onclick="copyBypassUrl()" 
                                            class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm rounded transition-colors">
                                        Copy
                                    </button>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Control Buttons -->
                        <div class="flex flex-col sm:flex-row gap-3">
                            <button onclick="disableMaintenance()" 
                                    class="flex-1 px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors font-medium">
                                <span class="material-icons mr-2">stop</span>
                                Disable Maintenance
                            </button>
                            
                            <button onclick="showExtendModal()" 
                                    class="flex-1 px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors font-medium">
                                <span class="material-icons mr-2">schedule</span>
                                Extend Time
                            </button>
                        </div>
                    @else
                        <!-- Site Online -->
                        <div class="bg-green-500/10 border border-green-500/30 rounded-lg p-4 mb-6">
                            <div class="flex items-center">
                                <span class="material-icons text-green-400 mr-3">check_circle</span>
                                <div>
                                    <h3 class="font-semibold text-green-400">✅ Site is Online</h3>
                                    <p class="text-green-200 text-sm">All systems operational</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Maintenance Controls -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                <h2 class="text-xl font-semibold text-white mb-6 flex items-center">
                    <span class="material-icons mr-2">build</span>
                    Maintenance Controls
                </h2>

                @if(!$isInMaintenance)
                <form id="maintenanceForm" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-zinc-300 mb-2">Maintenance Message</label>
                        <textarea name="message" id="message" rows="3" 
                                  class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg p-3"
                                  placeholder="Enter a message to display to users...">We're performing scheduled maintenance to improve your experience. We'll be back soon!</textarea>
                        <p class="text-zinc-500 text-xs mt-1">This message will be shown to visitors</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-300 mb-2">Expected Duration</label>
                        <div class="grid grid-cols-2 gap-3">
                            <select name="duration" id="duration" class="bg-zinc-800 border border-zinc-700 text-white rounded-lg p-3">
                                <option value="15">15 minutes</option>
                                <option value="30" selected>30 minutes</option>
                                <option value="60">1 hour</option>
                                <option value="120">2 hours</option>
                                <option value="240">4 hours</option>
                                <option value="480">8 hours</option>
                                <option value="1440">24 hours</option>
                            </select>
                            
                            <div class="flex items-center">
                                <input type="checkbox" name="auto_disable" id="auto_disable" 
                                       class="rounded border-zinc-700 bg-zinc-800 text-orange-500 mr-2">
                                <label for="auto_disable" class="text-sm text-zinc-300">Auto-disable</label>
                            </div>
                        </div>
                        <p class="text-zinc-500 text-xs mt-1">Estimated time for maintenance completion</p>
                    </div>

                    <div class="pt-4 border-t border-zinc-800">
                        <button type="button" onclick="enableMaintenance()" 
                                class="w-full px-6 py-4 bg-gradient-to-r from-red-600 to-orange-600 hover:from-red-700 hover:to-orange-700 text-white rounded-lg transition-all font-semibold text-lg">
                            <span class="material-icons mr-2">warning</span>
                            Enable Maintenance Mode
                        </button>
                    </div>
                </form>
                @else
                <div class="text-center py-8">
                    <span class="material-icons text-zinc-500 text-6xl mb-4">build</span>
                    <p class="text-zinc-400">Maintenance mode is currently active</p>
                    <p class="text-zinc-500 text-sm mt-2">Use the controls on the left to manage maintenance</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-8 bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
            <h2 class="text-xl font-semibold text-white mb-4 flex items-center">
                <span class="material-icons mr-2">flash_on</span>
                Quick Actions
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <button onclick="quickMaintenance(15)" 
                        class="p-4 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 rounded-lg transition-colors text-left">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-medium text-white">Quick 15min</h3>
                            <p class="text-zinc-400 text-sm">System updates</p>
                        </div>
                        <span class="material-icons text-zinc-400">schedule</span>
                    </div>
                </button>
                
                <button onclick="quickMaintenance(60)" 
                        class="p-4 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 rounded-lg transition-colors text-left">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-medium text-white">1 Hour</h3>
                            <p class="text-zinc-400 text-sm">Server maintenance</p>
                        </div>
                        <span class="material-icons text-zinc-400">schedule</span>
                    </div>
                </button>
                
                <button onclick="emergencyMaintenance()" 
                        class="p-4 bg-red-800/50 hover:bg-red-700/50 border border-red-700/50 rounded-lg transition-colors text-left">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-medium text-red-400">Emergency</h3>
                            <p class="text-red-300 text-sm">Immediate downtime</p>
                        </div>
                        <span class="material-icons text-red-400">warning</span>
                    </div>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Extend Modal -->
<div id="extendModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-zinc-900 border border-zinc-700 rounded-xl p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold text-white mb-4">Extend Maintenance</h3>
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Additional Time</label>
                <select id="extendMinutes" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg p-3">
                    <option value="15">15 minutes</option>
                    <option value="30">30 minutes</option>
                    <option value="60">1 hour</option>
                    <option value="120">2 hours</option>
                </select>
            </div>
            <div class="flex space-x-3">
                <button onclick="hideExtendModal()" class="flex-1 px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg">
                    Cancel
                </button>
                <button onclick="extendMaintenance()" class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                    Extend
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let autoRefreshInterval;

document.addEventListener('DOMContentLoaded', function() {
    startAutoRefresh();
    
    document.getElementById('autoRefresh').addEventListener('change', function() {
        if (this.checked) {
            startAutoRefresh();
        } else {
            stopAutoRefresh();
        }
    });
});

function startAutoRefresh() {
    autoRefreshInterval = setInterval(refreshStatus, 5000); // Every 5 seconds
}

function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
}

function refreshStatus() {
    fetch('/admin/maintenance/status')
        .then(response => response.json())
        .then(data => {
            updateStatusDisplay(data);
        })
        .catch(error => {
            console.error('Error refreshing status:', error);
        });
}

function updateStatusDisplay(status) {
    const indicator = document.getElementById('status-indicator');
    
    if (status.is_active) {
        indicator.innerHTML = `
            <div class="w-3 h-3 bg-red-500 rounded-full animate-pulse"></div>
            <span class="text-red-400 font-medium">Maintenance Active</span>
        `;
    } else {
        indicator.innerHTML = `
            <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
            <span class="text-green-400 font-medium">Site Online</span>
        `;
    }
    
    // Update page content if needed
    if (status.is_active !== {{ $isInMaintenance ? 'true' : 'false' }}) {
        location.reload();
    }
}

function enableMaintenance() {
    const form = document.getElementById('maintenanceForm');
    const formData = new FormData(form);
    
    if (!confirm('Are you sure you want to enable maintenance mode? This will take the site offline for regular users.')) {
        return;
    }
    
    fetch('/admin/maintenance/enable', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Maintenance mode enabled successfully');
            setTimeout(() => location.reload(), 1000);
        } else {
            showErrorMessage(data.message || 'Failed to enable maintenance mode');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('An error occurred while enabling maintenance mode');
    });
}

function disableMaintenance() {
    if (!confirm('Are you sure you want to disable maintenance mode and bring the site back online?')) {
        return;
    }
    
    fetch('/admin/maintenance/disable', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Maintenance mode disabled successfully');
            setTimeout(() => location.reload(), 1000);
        } else {
            showErrorMessage(data.message || 'Failed to disable maintenance mode');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('An error occurred while disabling maintenance mode');
    });
}

function showExtendModal() {
    document.getElementById('extendModal').classList.remove('hidden');
}

function hideExtendModal() {
    document.getElementById('extendModal').classList.add('hidden');
}

function extendMaintenance() {
    const minutes = document.getElementById('extendMinutes').value;
    
    fetch('/admin/maintenance/extend', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ minutes: parseInt(minutes) })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage(data.message);
            hideExtendModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showErrorMessage(data.message || 'Failed to extend maintenance');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('An error occurred while extending maintenance');
    });
}

function quickMaintenance(minutes) {
    if (!confirm(`Start ${minutes} minute maintenance mode?`)) return;
    
    const message = minutes === 15 ? 
        'Quick system updates in progress. Back in 15 minutes!' :
        'Scheduled maintenance in progress. Thank you for your patience.';
    
    const formData = new FormData();
    formData.append('message', message);
    formData.append('duration', minutes);
    formData.append('auto_disable', '1');
    
    fetch('/admin/maintenance/enable', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage(`${minutes} minute maintenance started`);
            setTimeout(() => location.reload(), 1000);
        }
    });
}

function emergencyMaintenance() {
    if (!confirm('⚠️ EMERGENCY MAINTENANCE\n\nThis will immediately take the site offline. Continue?')) return;
    
    const formData = new FormData();
    formData.append('message', '🚨 Emergency maintenance in progress. We apologize for the inconvenience and are working to resolve issues quickly.');
    formData.append('duration', '60');
    
    fetch('/admin/maintenance/enable', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Emergency maintenance activated');
            setTimeout(() => location.reload(), 1000);
        }
    });
}

function copyBypassUrl() {
    const input = document.getElementById('bypassUrl');
    input.select();
    input.setSelectionRange(0, 99999);
    
    navigator.clipboard.writeText(input.value).then(function() {
        showSuccessMessage('Bypass URL copied to clipboard');
    });
}

function showSuccessMessage(message) {
    // You can replace this with your preferred notification system
    alert('✅ ' + message);
}

function showErrorMessage(message) {
    // You can replace this with your preferred notification system
    alert('❌ ' + message);
}
</script>
@endpush