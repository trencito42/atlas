@props(['user', 'size' => 'md'])

@php
$subscription = $user->getActiveSubscription();
$plan = $subscription?->plan;

if (!$subscription || !$plan) {
    return;
}

// Get package color (fallback to plan color if available)
$color = $plan->color ?? '#f97316'; // Default orange color

// Badge text and icon based on plan
$badgeText = 'Premium'; // Always show "Premium" text
$icon = 'diamond';

// Size classes
$sizeClasses = [
    'sm' => 'px-2 py-1 text-[9px] gap-1',
    'md' => 'px-3 py-1 text-[10px] gap-1',
    'lg' => 'px-4 py-2 text-[11px] gap-2'
];

$iconSizes = [
    'sm' => '!text-[11px]',
    'md' => '!text-[13px]',
    'lg' => '!text-[15px]'
];

$sizeClass = $sizeClasses[$size] ?? $sizeClasses['md'];
$iconSize = $iconSizes[$size] ?? $iconSizes['md'];

// Format expiration date for tooltip
$expiresAt = $subscription->expires_at;
$tooltipText = "Premium Subscription" . ($expiresAt ? " • Expires " . $expiresAt->format('M j, Y') : '');

// Determine if expiring soon (within 7 days)
$isExpiringSoon = $subscription->isExpiringSoon();
$textColor = $isExpiringSoon ? '#fbbf24' : $color; // Yellow if expiring soon
@endphp

@php
// Generate unique ID for this badge instance
$badgeId = 'premium-badge-' . uniqid();
@endphp

<span class="bg-zinc-800/70 border border-zinc-600 inline-flex items-center rounded-lg font-semibold tracking-wide uppercase {{ $sizeClass }} cursor-help"
      style="color: {{ $textColor }}; border-color: {{ $color }}40;"
      id="{{ $badgeId }}"
      data-tooltip="{{ $tooltipText }}">
    <span class="material-icons {{ $iconSize }}" style="color: {{ $color }};">{{ $icon }}</span>
    <span style="color: {{ $color }};">{{ $badgeText }}</span>
    @if($isExpiringSoon)
        <span class="material-icons !text-[10px] text-amber-400 ml-1">warning</span>
    @endif
</span>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const badge = document.getElementById('{{ $badgeId }}');
    if (!badge) return;
    
    let tooltip = null;
    let showTimeout, hideTimeout;
    
    function createTooltip() {
        if (tooltip) return tooltip;
        
        tooltip = document.createElement('div');
        tooltip.className = 'fixed z-[9999] px-3 py-2 bg-zinc-900 text-white text-xs rounded-lg border border-zinc-700 shadow-lg pointer-events-none transition-opacity duration-200 opacity-0 whitespace-nowrap';
        tooltip.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.5)';
        tooltip.textContent = badge.dataset.tooltip;
        document.body.appendChild(tooltip);
        return tooltip;
    }
    
    function showTooltip(e) {
        clearTimeout(hideTimeout);
        showTimeout = setTimeout(() => {
            const tip = createTooltip();
            const rect = badge.getBoundingClientRect();
            const tipRect = tip.getBoundingClientRect();
            
            // Position above the badge, centered
            let left = rect.left + (rect.width / 2) - (tipRect.width / 2);
            let top = rect.top - tipRect.height - 8;
            
            // Keep tooltip within viewport
            if (left < 8) left = 8;
            if (left + tipRect.width > window.innerWidth - 8) {
                left = window.innerWidth - tipRect.width - 8;
            }
            if (top < 8) {
                // Show below if no space above
                top = rect.bottom + 8;
            }
            
            tip.style.left = left + 'px';
            tip.style.top = top + 'px';
            tip.style.opacity = '1';
        }, 100);
    }
    
    function hideTooltip() {
        clearTimeout(showTimeout);
        hideTimeout = setTimeout(() => {
            if (tooltip) {
                tooltip.style.opacity = '0';
                setTimeout(() => {
                    if (tooltip && tooltip.parentNode) {
                        tooltip.parentNode.removeChild(tooltip);
                        tooltip = null;
                    }
                }, 200);
            }
        }, 100);
    }
    
    // Desktop events
    badge.addEventListener('mouseenter', showTooltip);
    badge.addEventListener('mouseleave', hideTooltip);
    
    // Mobile events
    badge.addEventListener('touchstart', function(e) {
        e.preventDefault();
        showTooltip(e);
        // Hide after 3 seconds on mobile
        setTimeout(hideTooltip, 3000);
    });
    
    // Hide on scroll
    window.addEventListener('scroll', hideTooltip);
    window.addEventListener('resize', hideTooltip);
});
</script>