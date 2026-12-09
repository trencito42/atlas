// Real-time notifications component
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize if user is logged in and Echo is available
    if (window.Echo && window.userId) {
        // Listen for notification events on the user's private channel
        window.Echo.private(`user.${window.userId}`)
            .listen('NotificationReceived', (e) => {
                // Update notification count badge
                updateNotificationCount();
                
                // Add notification to dropdown (if dropdown exists)
                const notifContainer = document.querySelector('.notification-dropdown-items');
                if (notifContainer) {
                    const emptyMessage = notifContainer.querySelector('.no-notifications');
                    if (emptyMessage) {
                        emptyMessage.remove();
                    }
                    
                    // Create and prepend new notification
                    const notifItem = createNotificationItem(e.id, e.data.message || e.type, e.created_at);
                    notifContainer.prepend(notifItem);
                }
                
                // Show notification toast
                showNotificationToast(e.data.message || e.type);
            });
    }
});

// Update the notification counter badge
function updateNotificationCount() {
    fetch('/api/notifications/count')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
        })
        .catch(error => console.error('Error fetching notification count:', error));
}

// Create notification item HTML
function createNotificationItem(id, message, timestamp) {
    const date = new Date(timestamp);
    const timeAgo = timeAgoFromDate(date);
    
    const template = `
        <a href="/notifications/${id}/redirect" class="block px-4 py-3 hover:bg-zinc-800/50">
            <div class="flex items-start gap-3">
                <div class="w-2 h-2 rounded-full mt-1.5 bg-rose-500"></div>
                <div class="flex-1">
                    <div class="text-sm text-white font-medium">${message}</div>
                    <div class="text-xs text-zinc-500 mt-1">${timeAgo}</div>
                </div>
            </div>
        </a>
    `;
    
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = template.trim();
    return tempDiv.firstChild;
}

// Show notification toast
function showNotificationToast(message) {
    // Create toast element if it doesn't exist
    let toastContainer = document.getElementById('notification-toasts');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'notification-toasts';
        toastContainer.className = 'fixed bottom-4 right-4 z-50 flex flex-col gap-2';
        document.body.appendChild(toastContainer);
    }
    
    // Create toast
    const toast = document.createElement('div');
    toast.className = 'bg-zinc-800 border border-zinc-700 rounded-xl px-4 py-3 text-white shadow-lg transform translate-y-4 opacity-0 transition-all duration-300';
    toast.innerHTML = `
        <div class="flex items-center gap-2">
            <span class="material-icons text-emerald-400">notifications</span>
            <div class="flex-1">${message}</div>
            <button class="text-zinc-400 hover:text-white" onclick="this.parentNode.parentNode.remove()">
                <span class="material-icons">close</span>
            </button>
        </div>
    `;
    
    // Add to container and animate in
    toastContainer.appendChild(toast);
    setTimeout(() => {
        toast.classList.remove('translate-y-4', 'opacity-0');
    }, 10);
    
    // Remove after 5 seconds
    setTimeout(() => {
        toast.classList.add('translate-y-4', 'opacity-0');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 5000);
}

// Format time ago
function timeAgoFromDate(date) {
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) return 'just now';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)} minute(s) ago`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)} hour(s) ago`;
    if (diffInSeconds < 604800) return `${Math.floor(diffInSeconds / 86400)} day(s) ago`;
    
    // Format date for older notifications
    return `${date.toLocaleDateString()}`;
}