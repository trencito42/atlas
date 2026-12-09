const siteName = () => document.querySelector('meta[property="og:site_name"]')?.content || document.title;
/**
 * Custom context menu system
 * Provides contextual right-click menus for different elements
 */

// Wait for Alpine.js to be available
function initContextMenu() {
    if (typeof Alpine === 'undefined') {
        console.log('Alpine.js not yet available, retrying...');
        setTimeout(initContextMenu, 100);
        return;
    }
    
    console.log('Initializing Context Menu...');
    
    Alpine.data('contextMenu', () => ({
        show: false,
        x: 0,
        y: 0,
        type: 'default',
        target: null,
        menuItems: [],

        init() {
            // Prevent default context menu on the body
            document.addEventListener('contextmenu', (e) => {
                e.preventDefault();
                this.handleContextMenu(e);
            });

            // Close menu on click outside
            document.addEventListener('click', (e) => {
                if (!this.$el.contains(e.target)) {
                    this.hide();
                }
            });

            // Close menu on escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.hide();
                }
            });
        },

        handleContextMenu(e) {
            this.target = e.target;
            // Use clientX/clientY to get position relative to viewport, not page
            this.x = e.clientX;
            this.y = e.clientY;
            
            // Determine context based on target element
            this.type = this.getContextType(e.target);
            this.menuItems = this.getMenuItems(this.type, e.target);
            
            // Ensure menu stays within viewport
            this.adjustPosition();
            
            this.show = true;
        },

        getContextType(element) {
            // Check for specific context attributes or classes
            if (element.hasAttribute('data-context-menu')) {
                return element.getAttribute('data-context-menu');
            }
            
            // Check element itself first, then parent elements
            let currentElement = element;
            while (currentElement && currentElement !== document.body) {
                // Direct tag checks
                if (currentElement.tagName === 'IMG') return 'image';
                if (currentElement.tagName === 'A') return 'link';
                if (currentElement.matches('input, textarea, select')) return 'input';
                
                // Class and data attribute checks
                if (currentElement.matches('.forum-post, [data-post-id]')) return 'post';
                if (currentElement.matches('.user-profile, .user-card, .user-info, [data-user-id]')) return 'user';
                if (currentElement.matches('.server-card, .server-item, .server-info, [data-server-id], [data-server-ip]')) return 'server';
                if (currentElement.matches('.message-item, .chat-message, .pm-message, [data-message-id]')) return 'message';
                if (currentElement.matches('.topic-item, .topic-card, .forum-topic, [data-topic-id]')) return 'topic';
                if (currentElement.matches('.code-block, .highlight, pre code, .hljs')) return 'code';
                if (currentElement.matches('.admin-panel, .admin-section, .admin-card')) return 'admin';
                
                // Move to parent element
                currentElement = currentElement.parentElement;
            }
            
            return 'default';
        },

        getMenuItems(type, element) {
            const baseItems = {
                default: [
                    { 
                        label: 'Reload Page', 
                        icon: 'refresh', 
                        action: () => window.location.reload(),
                        shortcut: 'Ctrl+R'
                    },
                    { 
                        label: 'Back', 
                        icon: 'arrow_back', 
                        action: () => window.history.back(),
                        shortcut: 'Alt+←'
                    }
                ],

                post: [
                    { 
                        label: 'Reply', 
                        icon: 'reply', 
                        action: () => this.replyToPost(element)
                    },
                    { 
                        label: 'Quote', 
                        icon: 'format_quote', 
                        action: () => this.quotePost(element)
                    },
                    { 
                        label: 'Share Post', 
                        icon: 'share', 
                        action: () => this.sharePost(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'Report Post', 
                        icon: 'flag', 
                        action: () => this.reportPost(element),
                        className: 'text-red-400'
                    },
                    ...(this.canModeratePost(element) ? [
                        { type: 'separator' },
                        { 
                            label: 'Edit Post', 
                            icon: 'edit', 
                            action: () => this.editPost(element)
                        },
                        { 
                            label: 'Delete Post', 
                            icon: 'delete', 
                            action: () => this.deletePost(element),
                            className: 'text-red-400'
                        }
                    ] : [])
                ],

                topic: [
                    { 
                        label: 'View Topic', 
                        icon: 'visibility', 
                        action: () => this.viewTopic(element)
                    },
                    { 
                        label: 'Reply to Topic', 
                        icon: 'reply', 
                        action: () => this.replyToTopic(element)
                    },
                    { 
                        label: 'Subscribe', 
                        icon: 'notifications', 
                        action: () => this.subscribeTopic(element)
                    },
                    { 
                        label: 'Share Topic', 
                        icon: 'share', 
                        action: () => this.shareTopic(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'Copy Topic Link', 
                        icon: 'link', 
                        action: () => this.copyTopicLink(element)
                    },
                    { 
                        label: 'Report Topic', 
                        icon: 'flag', 
                        action: () => this.reportTopic(element),
                        className: 'text-red-400'
                    },
                    ...(this.canModerateTopic(element) ? [
                        { type: 'separator' },
                        { 
                            label: 'Edit Topic', 
                            icon: 'edit', 
                            action: () => this.editTopic(element)
                        },
                        { 
                            label: 'Lock Topic', 
                            icon: 'lock', 
                            action: () => this.lockTopic(element)
                        },
                        { 
                            label: 'Pin Topic', 
                            icon: 'push_pin', 
                            action: () => this.pinTopic(element)
                        },
                        { 
                            label: 'Delete Topic', 
                            icon: 'delete', 
                            action: () => this.deleteTopic(element),
                            className: 'text-red-400'
                        }
                    ] : [])
                ],

                user: [
                    { 
                        label: 'View Profile', 
                        icon: 'person', 
                        action: () => this.viewProfile(element)
                    },
                    { 
                        label: 'Send Message', 
                        icon: 'mail', 
                        action: () => this.sendMessage(element)
                    },
                    { 
                        label: 'Follow User', 
                        icon: 'person_add', 
                        action: () => this.followUser(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'Copy Profile Link', 
                        icon: 'link', 
                        action: () => this.copyProfileLink(element)
                    },
                    ...(this.canModerateUser(element) ? [
                        { type: 'separator' },
                        { 
                            label: 'View Admin Profile', 
                            icon: 'admin_panel_settings', 
                            action: () => this.viewAdminProfile(element)
                        },
                        { 
                            label: 'Ban User', 
                            icon: 'block', 
                            action: () => this.banUser(element),
                            className: 'text-red-400'
                        }
                    ] : [])
                ],

                server: [
                    { 
                        label: 'Connect to Server', 
                        icon: 'play_arrow', 
                        action: () => this.connectToServer(element)
                    },
                    { 
                        label: 'Copy IP Address', 
                        icon: 'content_copy', 
                        action: () => this.copyServerIP(element)
                    },
                    { 
                        label: 'View Server Info', 
                        icon: 'info', 
                        action: () => this.viewServerInfo(element)
                    },
                    { 
                        label: 'Add to Favorites', 
                        icon: 'favorite', 
                        action: () => this.addToFavorites(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'Refresh Status', 
                        icon: 'refresh', 
                        action: () => this.refreshServerStatus(element)
                    }
                ],

                message: [
                    { 
                        label: 'Reply', 
                        icon: 'reply', 
                        action: () => this.replyToMessage(element)
                    },
                    { 
                        label: 'Forward', 
                        icon: 'forward', 
                        action: () => this.forwardMessage(element)
                    },
                    { 
                        label: 'Copy Message', 
                        icon: 'content_copy', 
                        action: () => this.copyMessage(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'Mark as Unread', 
                        icon: 'mark_email_unread', 
                        action: () => this.markAsUnread(element)
                    },
                    { 
                        label: 'Delete Message', 
                        icon: 'delete', 
                        action: () => this.deleteMessage(element),
                        className: 'text-red-400'
                    }
                ],

                image: [
                    { 
                        label: 'View Full Size', 
                        icon: 'zoom_in', 
                        action: () => this.viewFullSizeImage(element)
                    },
                    { 
                        label: 'Save Image', 
                        icon: 'download', 
                        action: () => this.saveImage(element),
                        shortcut: 'Ctrl+S'
                    },
                    { 
                        label: 'Copy Image URL', 
                        icon: 'link', 
                        action: () => this.copyImageURL(element)
                    },
                    { 
                        label: 'Open in New Tab', 
                        icon: 'open_in_new', 
                        action: () => this.openImageInNewTab(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'Report Image', 
                        icon: 'flag', 
                        action: () => this.reportImage(element),
                        className: 'text-red-400'
                    }
                ],

                link: [
                    { 
                        label: 'Open Link', 
                        icon: 'open_in_new', 
                        action: () => this.openLink(element)
                    },
                    { 
                        label: 'Open in New Tab', 
                        icon: 'launch', 
                        action: () => this.openLinkInNewTab(element),
                        shortcut: 'Ctrl+Click'
                    },
                    { 
                        label: 'Copy Link', 
                        icon: 'link', 
                        action: () => this.copyLink(element),
                        shortcut: 'Ctrl+C'
                    },
                    { type: 'separator' },
                    { 
                        label: 'Bookmark Link', 
                        icon: 'bookmark_add', 
                        action: () => this.bookmarkLink(element)
                    }
                ],

                input: [
                    { 
                        label: 'Cut', 
                        icon: 'content_cut', 
                        action: () => document.execCommand('cut'),
                        shortcut: 'Ctrl+X'
                    },
                    { 
                        label: 'Copy', 
                        icon: 'content_copy', 
                        action: () => document.execCommand('copy'),
                        shortcut: 'Ctrl+C'
                    },
                    { 
                        label: 'Paste', 
                        icon: 'content_paste', 
                        action: () => document.execCommand('paste'),
                        shortcut: 'Ctrl+V'
                    },
                    { type: 'separator' },
                    { 
                        label: 'Select All', 
                        icon: 'select_all', 
                        action: () => element.select(),
                        shortcut: 'Ctrl+A'
                    },
                    { 
                        label: 'Clear', 
                        icon: 'clear', 
                        action: () => element.value = ''
                    }
                ],

                code: [
                    { 
                        label: 'Copy Code', 
                        icon: 'content_copy', 
                        action: () => this.copyCode(element)
                    },
                    { 
                        label: 'Select All', 
                        icon: 'select_all', 
                        action: () => this.selectAllCode(element)
                    },
                    { 
                        label: 'Download as File', 
                        icon: 'download', 
                        action: () => this.downloadCode(element)
                    },
                    { type: 'separator' },
                    { 
                        label: 'View in Editor', 
                        icon: 'code', 
                        action: () => this.viewInEditor(element)
                    }
                ],

                admin: [
                    { 
                        label: 'Quick Actions', 
                        icon: 'bolt', 
                        action: () => this.showQuickActions()
                    },
                    { 
                        label: 'System Status', 
                        icon: 'monitor_heart', 
                        action: () => this.showSystemStatus()
                    },
                    { 
                        label: 'View Logs', 
                        icon: 'description', 
                        action: () => this.viewLogs()
                    },
                    { type: 'separator' },
                    { 
                        label: 'Cache Management', 
                        icon: 'cleaning_services', 
                        action: () => this.manageCaches()
                    },
                    { 
                        label: 'Backup System', 
                        icon: 'backup', 
                        action: () => this.backupSystem()
                    }
                ]
            };

            return baseItems[type] || baseItems.default;
        },

        adjustPosition() {
            this.$nextTick(() => {
                const menu = this.$refs.menu;
                if (!menu) return;

                const rect = menu.getBoundingClientRect();
                const viewportWidth = window.innerWidth;
                const viewportHeight = window.innerHeight;

                // Adjust horizontal position
                if (this.x + rect.width > viewportWidth) {
                    this.x = viewportWidth - rect.width - 10;
                }

                // Adjust vertical position
                if (this.y + rect.height > viewportHeight) {
                    this.y = viewportHeight - rect.height - 10;
                }
            });
        },

        hide() {
            this.show = false;
            this.target = null;
        },

        executeAction(item) {
            if (item.action) {
                item.action();
            }
            this.hide();
        },

        // Permission checks
        canModeratePost(element) {
            // Check if user has moderation rights
            return window.Laravel?.user?.roles?.includes('admin') || 
                   window.Laravel?.user?.roles?.includes('moderator');
        },

        canModerateTopic(element) {
            return window.Laravel?.user?.roles?.includes('admin') || 
                   window.Laravel?.user?.roles?.includes('moderator');
        },

        canModerateUser(element) {
            return window.Laravel?.user?.roles?.includes('admin');
        },

        // Action methods
        // Post actions
        replyToPost(element) {
            const postId = element.closest('.forum-post')?.dataset.postId;
            if (postId) {
                window.location.href = `/posts/${postId}/reply`;
            }
        },

        quotePost(element) {
            const postContent = element.closest('.forum-post')?.querySelector('.post-content')?.textContent;
            if (postContent) {
                // Add to reply form if exists
                const replyForm = document.querySelector('#reply-content');
                if (replyForm) {
                    replyForm.value += `[quote]${postContent}[/quote]\n\n`;
                    replyForm.focus();
                }
            }
        },

        sharePost(element) {
            const postId = element.closest('.forum-post')?.dataset.postId;
            if (postId && navigator.share) {
                navigator.share({
                    title: siteName() + ' post',
                    url: `${window.location.origin}/posts/${postId}`
                });
            } else {
                this.copyToClipboard(`${window.location.origin}/posts/${postId}`);
            }
        },

        reportPost(element) {
            const postId = element.closest('.forum-post')?.dataset.postId;
            if (postId) {
                window.open(`/report/post/${postId}`, '_blank', 'width=600,height=400');
            }
        },

        // User actions
        viewProfile(element) {
            const userId = element.closest('.user-profile')?.dataset.userId ||
                          element.dataset.userId;
            if (userId) {
                window.location.href = `/users/${userId}`;
            }
        },

        sendMessage(element) {
            const userId = element.closest('.user-profile')?.dataset.userId ||
                          element.closest('[data-user-id]')?.dataset.userId ||
                          element.dataset.userId;
            if (userId) {
                window.location.href = `/messages/new?to=${userId}`;
            }
        },

        followUser(element) {
            const userId = element.closest('.user-profile')?.dataset.userId ||
                          element.closest('[data-user-id]')?.dataset.userId ||
                          element.dataset.userId;
            if (userId) {
                fetch(`/users/${userId}/follow`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        'Content-Type': 'application/json',
                    }
                }).then(response => response.json()).then(data => {
                    if (data.success) {
                        this.showToast(data.following ? 'Now following user!' : 'Unfollowed user!');
                    }
                }).catch(() => {
                    this.showToast('Follow feature coming soon!');
                });
            }
        },

        copyProfileLink(element) {
            const userId = element.closest('.user-profile')?.dataset.userId ||
                          element.closest('[data-user-id]')?.dataset.userId ||
                          element.dataset.userId;
            if (userId) {
                this.copyToClipboard(`${window.location.origin}/users/${userId}`);
            }
        },

        viewAdminProfile(element) {
            const userId = element.closest('.user-profile')?.dataset.userId ||
                          element.closest('[data-user-id]')?.dataset.userId ||
                          element.dataset.userId;
            if (userId) {
                window.location.href = `/admin/users/${userId}`;
            }
        },

        banUser(element) {
            const userId = element.closest('.user-profile')?.dataset.userId ||
                          element.closest('[data-user-id]')?.dataset.userId ||
                          element.dataset.userId;
            if (userId && confirm('Are you sure you want to ban this user?')) {
                fetch(`/admin/users/${userId}/ban`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        'Content-Type': 'application/json',
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('User banned successfully!');
                        setTimeout(() => window.location.reload(), 1000);
                    }
                });
            }
        },

        // Server actions
        connectToServer(element) {
            const serverIP = element.closest('.server-card')?.dataset.serverIp;
            if (serverIP) {
                window.open(`steam://connect/${serverIP}`);
            }
        },

        copyServerIP(element) {
            const serverIP = element.closest('.server-card')?.dataset.serverIp ||
                           element.closest('[data-server-ip]')?.dataset.serverIp;
            if (serverIP) {
                this.copyToClipboard(serverIP);
            }
        },

        viewServerInfo(element) {
            const serverId = element.closest('.server-card')?.dataset.serverId ||
                           element.closest('[data-server-id]')?.dataset.serverId;
            if (serverId) {
                window.location.href = `/servers/${serverId}`;
            }
        },

        addToFavorites(element) {
            const serverId = element.closest('.server-card')?.dataset.serverId ||
                           element.closest('[data-server-id]')?.dataset.serverId;
            if (serverId) {
                fetch(`/servers/${serverId}/favorite`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        'Content-Type': 'application/json',
                    }
                }).then(response => response.json()).then(data => {
                    if (data.success) {
                        this.showToast(data.favorited ? 'Added to favorites!' : 'Removed from favorites!');
                    }
                }).catch(() => {
                    this.showToast('Favorites feature coming soon!');
                });
            }
        },

        refreshServerStatus(element) {
            const serverId = element.closest('.server-card')?.dataset.serverId ||
                           element.closest('[data-server-id]')?.dataset.serverId;
            if (serverId) {
                this.showToast('Refreshing server status...');
                fetch(`/api/servers/${serverId}/status`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                }).then(response => response.json()).then(data => {
                    this.showToast('Server status updated!');
                    // Update the UI with new status
                    setTimeout(() => window.location.reload(), 1000);
                }).catch(() => {
                    this.showToast('Could not refresh server status');
                });
            }
        },

        // Message actions
        replyToMessage(element) {
            const messageId = element.closest('[data-message-id]')?.dataset.messageId;
            if (messageId) {
                window.location.href = `/messages/${messageId}/reply`;
            }
        },

        forwardMessage(element) {
            const messageId = element.closest('[data-message-id]')?.dataset.messageId;
            if (messageId) {
                window.location.href = `/messages/${messageId}/forward`;
            }
        },

        copyMessage(element) {
            const messageContent = element.closest('[data-message-id]')?.querySelector('.message-content')?.textContent ||
                                 element.textContent;
            if (messageContent) {
                this.copyToClipboard(messageContent);
            }
        },

        markAsUnread(element) {
            const messageId = element.closest('[data-message-id]')?.dataset.messageId;
            if (messageId) {
                fetch(`/messages/${messageId}/unread`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        'Content-Type': 'application/json',
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Message marked as unread!');
                        setTimeout(() => window.location.reload(), 1000);
                    }
                });
            }
        },

        deleteMessage(element) {
            const messageId = element.closest('[data-message-id]')?.dataset.messageId;
            if (messageId && confirm('Are you sure you want to delete this message?')) {
                fetch(`/messages/${messageId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Message deleted!');
                        setTimeout(() => window.location.reload(), 1000);
                    }
                });
            }
        },

        // Code actions
        downloadCode(element) {
            const code = element.textContent || element.innerText;
            const blob = new Blob([code], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'code-snippet.txt';
            link.click();
            URL.revokeObjectURL(url);
        },

        viewInEditor(element) {
            const code = element.textContent || element.innerText;
            // Open in a popup window with code editor
            const popup = window.open('', '_blank', 'width=800,height=600');
            popup.document.write(`
                <html>
                    <head><title>Code Viewer</title></head>
                    <body style="margin:0; font-family: monospace;">
                        <textarea style="width:100%; height:100%; border:none; padding:10px; resize:none;">${code}</textarea>
                    </body>
                </html>
            `);
        },

        // Admin actions
        showQuickActions() {
            // Open admin quick actions modal
            this.showToast('Admin quick actions coming soon!');
        },

        showSystemStatus() {
            window.open('/admin/system-status', '_blank');
        },

        viewLogs() {
            window.open('/admin/logs', '_blank');
        },

        manageCaches() {
            if (confirm('Clear all caches? This may temporarily slow down the site.')) {
                fetch('/admin/cache/clear', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Caches cleared successfully!');
                    }
                });
            }
        },

        backupSystem() {
            if (confirm('Start system backup? This may take several minutes.')) {
                fetch('/admin/backup', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Backup started! You will be notified when complete.');
                    }
                });
            }
        },

        // Post moderation actions
        editPost(element) {
            const postId = element.closest('.forum-post')?.dataset.postId ||
                         element.closest('[data-post-id]')?.dataset.postId;
            if (postId) {
                window.location.href = `/posts/${postId}/edit`;
            }
        },

        deletePost(element) {
            const postId = element.closest('.forum-post')?.dataset.postId ||
                         element.closest('[data-post-id]')?.dataset.postId;
            if (postId && confirm('Are you sure you want to delete this post?')) {
                fetch(`/admin/posts/${postId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Post deleted!');
                        setTimeout(() => window.location.reload(), 1000);
                    }
                });
            }
        },

        // Image actions
        viewFullSizeImage(element) {
            const src = element.src || element.dataset.src;
            if (src) {
                window.open(src, '_blank');
            }
        },

        saveImage(element) {
            const src = element.src || element.dataset.src;
            if (src) {
                const link = document.createElement('a');
                link.href = src;
                link.download = src.split('/').pop();
                link.click();
            }
        },

        copyImageURL(element) {
            const src = element.src || element.dataset.src;
            if (src) {
                this.copyToClipboard(src);
            }
        },

        openImageInNewTab(element) {
            const src = element.src || element.dataset.src;
            if (src) {
                window.open(src, '_blank');
            }
        },

        reportImage(element) {
            const src = element.src || element.dataset.src;
            if (src) {
                // Open report dialog with image URL
                alert('Image report functionality will be implemented');
            }
        },

        // Link actions
        openLink(element) {
            const href = element.href || element.closest('a')?.href;
            if (href) {
                window.location.href = href;
            }
        },

        openLinkInNewTab(element) {
            const href = element.href || element.closest('a')?.href;
            if (href) {
                window.open(href, '_blank');
            }
        },

        copyLink(element) {
            const href = element.href || element.closest('a')?.href;
            if (href) {
                this.copyToClipboard(href);
            }
        },

        bookmarkLink(element) {
            const href = element.href || element.closest('a')?.href;
            const title = element.title || element.textContent || siteName();
            
            if (href) {
                // Try to use the Bookmark API if available
                if (window.external && window.external.AddFavorite) {
                    // Internet Explorer
                    window.external.AddFavorite(href, title);
                } else if (window.sidebar && window.sidebar.addPanel) {
                    // Firefox (older versions)
                    window.sidebar.addPanel(title, href, '');
                } else {
                    // Modern browsers - show instructions
                    const shortcut = navigator.platform.indexOf('Mac') > -1 ? 'Cmd+D' : 'Ctrl+D';
                    this.showToast(`Press ${shortcut} to bookmark this link`);
                    
                    // Copy link to clipboard as fallback
                    this.copyToClipboard(href);
                }
            }
        },

        // Code actions
        copyCode(element) {
            const code = element.textContent || element.innerText;
            this.copyToClipboard(code);
        },

        selectAllCode(element) {
            const range = document.createRange();
            range.selectNodeContents(element);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        },

        // Topic actions
        viewTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                window.location.href = `/topics/${topicId}`;
            }
        },

        replyToTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                window.location.href = `/topics/${topicId}#reply`;
            }
        },

        subscribeTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                // Make AJAX request to subscribe
                fetch(`/topics/${topicId}/subscribe`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        'Content-Type': 'application/json',
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Subscribed to topic!');
                    }
                });
            }
        },

        shareTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId && navigator.share) {
                navigator.share({
                    title: siteName() + ' topic',
                    url: `${window.location.origin}/topics/${topicId}`
                });
            } else if (topicId) {
                this.copyToClipboard(`${window.location.origin}/topics/${topicId}`);
            }
        },

        copyTopicLink(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                this.copyToClipboard(`${window.location.origin}/topics/${topicId}`);
            }
        },

        reportTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                window.open(`/report/topic/${topicId}`, '_blank', 'width=600,height=400');
            }
        },

        editTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                window.location.href = `/topics/${topicId}/edit`;
            }
        },

        lockTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                fetch(`/admin/topics/${topicId}/lock`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Topic locked!');
                        setTimeout(() => window.location.reload(), 1000);
                    }
                });
            }
        },

        pinTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId) {
                fetch(`/admin/topics/${topicId}/pin`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Topic pinned!');
                        setTimeout(() => window.location.reload(), 1000);
                    }
                });
            }
        },

        deleteTopic(element) {
            const topicId = element.closest('[data-topic-id]')?.dataset.topicId;
            if (topicId && confirm('Are you sure you want to delete this topic?')) {
                fetch(`/admin/topics/${topicId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    }
                }).then(response => {
                    if (response.ok) {
                        this.showToast('Topic deleted!');
                        setTimeout(() => window.location.href = '/forums', 1500);
                    }
                });
            }
        },

        // Utility methods
        copyToClipboard(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showToast('Copied to clipboard!');
                });
            } else {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                this.showToast('Copied to clipboard!');
            }
        },

        showToast(message) {
            // Create a simple toast notification
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-zinc-800 text-white px-4 py-2 rounded-lg shadow-lg transition-opacity';
            toast.style.zIndex = '999999';
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => document.body.removeChild(toast), 300);
            }, 2000);
        }
    }));
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', initContextMenu);

// Also try on Alpine init event
document.addEventListener('alpine:init', initContextMenu);