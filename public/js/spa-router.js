/**
 * SPA Router
 * Provides smooth navigation without full page reloads
 * Conservative approach to prevent breaking existing functionality
 */
class SPARouter {
    constructor(options = {}) {
        this.options = {
            container: '#app-content',
            progressBar: true,
            cache: false, // Disable cache initially to prevent issues
            transition: 'none', // Disable transitions initially
            maxCacheSize: 50,
            ...options
        };
        
        this.cache = new Map();
        this.currentRequest = null;
        this.isNavigating = false;
        
        this.init();
    }

    init() {
        // Create progress bar
        if (this.options.progressBar) {
            this.createProgressBar();
        }

        // Intercept all link clicks
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (this.shouldInterceptLink(link, e)) {
                e.preventDefault();
                this.navigate(link.href);
            }
        });

        // Handle browser back/forward
        window.addEventListener('popstate', (e) => {
            if (e.state && e.state.spa) {
                this.navigate(window.location.href, false, true);
            }
        });

        // Handle form submissions
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (this.shouldInterceptForm(form)) {
                e.preventDefault();
                this.submitForm(form);
            }
        });

        // Mark initial state
        history.replaceState({ spa: true, url: window.location.href }, document.title, window.location.href);
    }

    shouldInterceptLink(link, event) {
        if (!link || !link.href) return false;
        if (event.ctrlKey || event.metaKey || event.shiftKey) return false;
        if (link.target && link.target !== '_self') return false;
        if (link.hasAttribute('download')) return false;
        if (link.href.includes('#') && link.href.split('#')[0] === window.location.href.split('#')[0]) return false;
        if (link.classList.contains('no-spa')) return false;
        
        // Only intercept same-origin links
        const url = new URL(link.href);
        return url.origin === window.location.origin;
    }

    shouldInterceptForm(form) {
        if (form.method.toLowerCase() === 'get') return true;
        if (form.classList.contains('spa-form')) return true;
        return false;
    }

    async navigate(url, pushState = true, isPopState = false) {
        // Conservative approach: fallback to regular navigation if there are any issues
        try {
            if (this.isNavigating) {
                if (this.currentRequest) {
                    this.currentRequest.abort();
                }
                return;
            }

            this.isNavigating = true;
            
            // Show minimal progress indication
            this.showProgress();

            // Fetch new content with minimal headers
            const controller = new AbortController();
            this.currentRequest = controller;

            const fetchResponse = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-SPA-Request': 'true'
                },
                signal: controller.signal
            });

            if (!fetchResponse.ok) {
                throw new Error(`HTTP ${fetchResponse.status}`);
            }

            const response = await fetchResponse.text();
            
            // Simple content update without breaking existing functionality
            await this.updateContent(response);

            // Update URL and history
            if (pushState && !isPopState) {
                history.pushState({ spa: true, url }, '', url);
            }

            // Handle anchor links
            if (url.includes('#')) {
                const hash = url.split('#')[1];
                setTimeout(() => this.handleAnchor(hash), 100);
            } else {
                // Scroll to top for new pages
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            // Update page title
            this.updateTitle(response);

            // Dispatch navigation event
            window.dispatchEvent(new CustomEvent('spa:navigated', {
                detail: { url, isPopState }
            }));

        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('SPA Navigation Error:', error);
                // Immediate fallback to regular navigation
                window.location.href = url;
                return;
            }
        } finally {
            this.hideProgress();
            this.isNavigating = false;
            this.currentRequest = null;
        }
    }

    async updateContent(html) {
        // Simple content replacement without breaking existing functionality
        const container = document.querySelector(this.options.container);
        if (!container) {
            // Fallback if container not found
            throw new Error(`Container ${this.options.container} not found`);
        }

        // Extract content from response
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newContent = doc.querySelector(this.options.container);

        if (!newContent) {
            // If SPA content extraction fails, fallback to regular navigation
            throw new Error('Content container not found in response');
        }

        // Simple content replacement without transitions to avoid breaking things
        container.innerHTML = newContent.innerHTML;
        
        // Trigger a custom event that existing scripts can listen to
        window.dispatchEvent(new CustomEvent('spa:content-updated', {
            detail: { container }
        }));
    }

    updateTitle(html) {
        // Simple title update
        const titleMatch = html.match(/<title[^>]*>([^<]+)<\/title>/i);
        if (titleMatch) {
            document.title = titleMatch[1];
        }
    }

    handleAnchor(hash) {
        // Handle post anchors specially
        if (hash.startsWith('post-')) {
            const postId = hash.substring(5);
            const postElement = document.getElementById(`post-${postId}`);
            
            if (postElement) {
                setTimeout(() => {
                    postElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    postElement.classList.add('highlight-post');
                    setTimeout(() => postElement.classList.remove('highlight-post'), 3000);
                }, 100);
            } else {
                // Post not on current page, redirect to post route
                this.navigate(`/posts/${postId}`);
                return;
            }
        } else {
            // Regular anchor
            const element = document.getElementById(hash);
            if (element) {
                setTimeout(() => {
                    element.scrollIntoView({ behavior: 'smooth' });
                }, 100);
            }
        }
    }

    async submitForm(form) {
        this.showProgress();

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: form.method,
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-SPA-Request': 'true'
                }
            });

            if (response.redirected) {
                // Handle redirect
                this.navigate(response.url);
            } else {
                const html = await response.text();
                await this.updateContent(html);
            }
        } catch (error) {
            console.error('SPA Form Error:', error);
            form.submit(); // Fallback
        } finally {
            this.hideProgress();
        }
    }

    createProgressBar() {
        const progressBar = document.createElement('div');
        progressBar.id = 'spa-progress';
        progressBar.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(90deg, #10b981, #34d399);
            z-index: 9999;
            transition: width 0.3s ease, opacity 0.3s ease;
            opacity: 0;
        `;
        document.body.appendChild(progressBar);
    }

    showProgress() {
        const progressBar = document.getElementById('spa-progress');
        if (progressBar) {
            progressBar.style.opacity = '1';
            progressBar.style.width = '70%';
        }
    }

    hideProgress() {
        const progressBar = document.getElementById('spa-progress');
        if (progressBar) {
            progressBar.style.width = '100%';
            setTimeout(() => {
                progressBar.remove();
            }, 200);
        }
    }

    showLoadingSpinner() {
        if (document.querySelector('.spa-loading-spinner')) return;
        
        const spinner = document.createElement('div');
        spinner.className = 'spa-loading-spinner';
        spinner.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(spinner);
    }

    hideLoadingSpinner() {
        const spinner = document.querySelector('.spa-loading-spinner');
        if (spinner) {
            spinner.remove();
        }
    }

    showError(message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'spa-error-message';
        errorDiv.textContent = message;
        document.body.appendChild(errorDiv);
        
        setTimeout(() => {
            errorDiv.remove();
        }, 3000);
    }

    delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    // Debug method for development
    debug() {
        console.log('SPA Router Debug Info:', {
            isNavigating: this.isNavigating,
            cacheSize: this.cache.size,
            options: this.options,
            currentURL: window.location.href,
            cacheKeys: Array.from(this.cache.keys())
        });
    }

    // Clear cache method
    clearCache() {
        this.cache.clear();
        console.log('SPA Router cache cleared');
    }

    // Method to disable SPA for specific elements
    disableSPAFor(selector) {
        document.querySelectorAll(selector).forEach(element => {
            element.classList.add('no-spa');
        });
    }

    // Public API methods
    prefetch(url) {
        if (!this.cache.has(url)) {
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-SPA-Request': 'true'
                }
            }).then(response => response.text())
              .then(html => this.cache.set(url, html))
              .catch(() => {}); // Silent fail for prefetch
        }
    }

    clearCache() {
        this.cache.clear();
    }

    isSupported() {
        return !!(window.history && window.history.pushState && window.fetch);
    }
}

// Auto-initialize if supported
document.addEventListener('DOMContentLoaded', function() {
    if (!window.spaRouter) {
        window.spaRouter = new SPARouter({
            container: '#app-content',
            progressBar: true,
            cache: true,
            transition: 'fade'
        });
    }
});

// Export for manual initialization
window.SPARouter = SPARouter;