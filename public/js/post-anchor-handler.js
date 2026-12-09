/**
 * Minimal Post Anchor Handler
 * Only handles post anchor links without breaking existing functionality
 */
document.addEventListener('DOMContentLoaded', function() {
    // Only handle post anchor functionality - no SPA routing
    function handlePostAnchorLinks() {
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a');
            if (!link || !link.href) return;
            
            // Only handle post anchor links like #post-123
            const href = link.getAttribute('href');
            if (href && href.includes('#post-')) {
                const url = new URL(link.href);
                const hash = url.hash;
                
                // If it's on the same page, just scroll to it
                if (url.pathname === window.location.pathname) {
                    e.preventDefault();
                    const postId = hash.substring(6); // Remove '#post-'
                    const postElement = document.getElementById('post-' + postId);
                    
                    if (postElement) {
                        postElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        
                        // Add highlight effect
                        postElement.classList.add('highlight-post');
                        setTimeout(function() {
                            postElement.classList.remove('highlight-post');
                        }, 3000);
                        
                        // Update URL without reload
                        history.pushState(null, '', hash);
                    }
                }
                // If it's on a different page, let the PostController handle it (server-side)
            }
        });
    }
    
    // Initialize post anchor handling
    handlePostAnchorLinks();
    
    // Handle direct anchor navigation on page load
    if (window.location.hash && window.location.hash.startsWith('#post-')) {
        setTimeout(function() {
            const postId = window.location.hash.substring(6);
            const postElement = document.getElementById('post-' + postId);
            
            if (postElement) {
                postElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                postElement.classList.add('highlight-post');
                setTimeout(function() {
                    postElement.classList.remove('highlight-post');
                }, 3000);
            }
        }, 100);
    }
    
    console.log('Post anchor handler initialized');
});