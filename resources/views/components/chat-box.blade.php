@php
  $canViewChat = auth()->check() && \Illuminate\Support\Facades\Gate::forUser(auth()->user())->allows('view-chat');
  $canSendChat = auth()->check() && \Illuminate\Support\Facades\Gate::forUser(auth()->user())->allows('send-chat');
  $canModerateChat = auth()->check() && \Illuminate\Support\Facades\Gate::forUser(auth()->user())->allows('moderate-chat');
  $canCreateRoom = auth()->check() && \Illuminate\Support\Facades\Gate::forUser(auth()->user())->allows('create-chat-room');
  $csrfToken = csrf_token(); // Get the token directly
@endphp

@if($canViewChat)
<div id="chat" class="w-full max-w-full overflow-hidden">
  <!-- Hidden CSRF token for JavaScript -->
  <input type="hidden" id="chat-csrf-token" value="{{ $csrfToken }}">
  
  <style>
    #chat * {
      word-wrap: break-word;
      overflow-wrap: break-word;
      max-width: 100%;
    }
    
    #chat-messages {
      touch-action: pan-y;
      overscroll-behavior-x: none;
      overscroll-behavior-y: contain;
    }
    
    /* Prevent horizontal scrolling on mobile */
    @media (max-width: 768px) {
      #chat {
        overflow-x: hidden;
        max-width: 100vw;
      }
      
      #chat * {
        max-width: 100%;
        overflow-x: hidden;
      }
    }
  </style>
  
  <!-- Compact header with status and controls -->
  <div class="flex items-center justify-between gap-3 mb-3">
    <div class="flex items-center gap-2">
      <span id="chat-connection-status" class="inline-flex items-center px-2 py-1 bg-yellow-500/20 border border-yellow-500/30 text-yellow-400 text-xs rounded-md">
        <div class="w-1.5 h-1.5 bg-yellow-400 rounded-full mr-1.5"></div>Connecting...
      </span>
      <div class="relative">
        <select id="chat-room-select" class="px-2 py-1 bg-zinc-800 border border-zinc-700 text-white text-xs rounded-md focus:border-orange-500 appearance-none pr-6">
          <option value="">All Rooms</option>
        </select>
        <i class="material-icons absolute right-1 top-1/2 -translate-y-1/2 text-zinc-500 pointer-events-none !text-sm">expand_more</i>
      </div>
    </div>
    
    <div class="flex items-center gap-1">
      @if($canCreateRoom)
      <button id="chat-room-create-btn" class="px-2 py-1 bg-orange-500/20 border border-orange-500/30 text-orange-400 rounded-md hover:bg-orange-500/30 transition-all duration-200" title="Create room">
        <i class="material-icons !text-sm">add</i>
      </button>
      @endif
      @if($canModerateChat)
      <button id="chat-prune" class="px-2 py-1 bg-red-500/20 border border-red-500/30 text-red-400 rounded-md hover:bg-red-500/30 transition-all duration-200" title="Clear chat">
        <i class="material-icons !text-sm">delete</i>
      </button>
      @endif
    </div>
  </div>
  
  <!-- Loading state -->
  <div id="chat-loading" class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-3 h-80 flex items-center justify-center">
    <div class="text-center">
      <div class="inline-block animate-spin rounded-full h-6 w-6 border-t-2 border-orange-500 border-r-2 border-b-2 border-zinc-700 mb-2"></div>
      <p class="text-zinc-400 text-sm">Loading...</p>
    </div>
  </div>
  
  <!-- Messages container -->
  <div id="chat-messages" class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-2 h-80 overflow-y-auto overflow-x-hidden text-sm space-y-1 hidden touch-pan-y overscroll-y-contain"></div>
  
  <!-- Error state -->
  <div id="chat-error" class="bg-zinc-800/50 border border-rose-700/30 rounded-lg p-3 h-80 flex items-center justify-center hidden overflow-x-hidden">
    <div class="text-center">
      <i class="material-icons text-rose-500 !text-2xl mb-2">error</i>
      <h3 class="text-rose-300 font-medium mb-1">Failed to load chat</h3>
      <p id="chat-error-message" class="text-zinc-400 text-sm mb-3">An error occurred while loading the chat messages.</p>
      <button id="chat-retry" class="px-3 py-1.5 bg-zinc-700 hover:bg-zinc-600 rounded-md text-white text-sm transition-all">
        <i class="material-icons !text-sm mr-1">refresh</i>Try Again
      </button>
    </div>
  </div>
  
  <div id="typing-indicators" class="text-xs text-zinc-400 italic mt-1 h-3"></div>
  
  @auth
  @if($canSendChat)
  <form id="chat-form" class="mt-2">
    <input type="hidden" name="_token" value="{{ $csrfToken }}">
    <div class="relative">
      <textarea id="chat-input" name="content" rows="1" maxlength="500" placeholder="Type your message..." 
        class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 text-white text-sm rounded-lg focus:border-orange-500 focus:ring-1 focus:ring-orange-500/20 transition-all resize-none pr-12"></textarea>
      <button type="submit" id="chat-send-btn" 
        class="absolute right-1 bottom-1 p-1.5 bg-orange-500 hover:bg-orange-600 text-white rounded-md transition-all duration-200">
        <i class="material-icons !text-base">send</i>
      </button>
    </div>
  </form>
  <div id="chat-alerts" class="mt-2 space-y-1"></div>
  @else
  <div class="mt-2 text-center py-3 bg-zinc-800/50 border border-zinc-700 rounded-lg">
    <i class="material-icons text-zinc-500 !text-sm mb-1">lock</i>
    <div class="text-xs text-zinc-400">
      <a href="{{ route('login') }}" class="text-orange-400 hover:text-orange-300">Login</a> to chat
    </div>
  </div>
  @endif
  @if(!$canSendChat)
  <div class="mt-2 text-center py-3 bg-zinc-800/50 border border-zinc-700 rounded-lg">
    <i class="material-icons text-zinc-500 !text-sm mb-1">no_encryption</i>
    <div class="text-xs text-zinc-400">
      No permission to send messages
    </div>
  </div>
  @endif
  @endauth
  
  <!-- Likes modal -->
  <div id="chat-likes-modal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black bg-opacity-50" id="chat-likes-backdrop"></div>
    <div class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-zinc-800 border border-zinc-700 rounded-xl shadow-xl p-6  max-w-md">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-medium text-white flex items-center">
          <i class="material-icons text-rose-400 !text-base ">favorite</i>
          <span id="chat-likes-title">Message Likes</span>
        </h3>
        <button id="chat-likes-close" class="text-zinc-400 hover:text-white">
          <i class="material-icons">close</i>
        </button>
      </div>
      
      <!-- Loading spinner -->
      <div id="chat-likes-loading" class="py-8 text-center">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-t-2 border-orange-500 border-r-2 border-b-2 border-zinc-700 mb-2"></div>
        <p class="text-zinc-400">Loading likes...</p>
      </div>
      
      <!-- Error message -->
      <div id="chat-likes-error" class="hidden py-6 text-center">
        <i class="material-icons text-red-400 !text-2xl mb-2">error_outline</i>
        <p class="text-red-400">Failed to load likes</p>
      </div>
      
      <!-- Users list -->
      <div id="chat-likes-list" class="hidden max-h-72 overflow-y-auto space-y-2 my-2"></div>
      
      <!-- Empty state -->
      <div id="chat-likes-empty" class="hidden py-6 text-center">
        <i class="material-icons text-zinc-500 !text-2xl mb-2">sentiment_dissatisfied</i>
        <p class="text-zinc-400">No likes yet</p>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  // DOM Elements
  const messagesContainer = document.getElementById('chat-messages');
  const loadingIndicator = document.getElementById('chat-loading');
  const errorContainer = document.getElementById('chat-error');
  const errorMessage = document.getElementById('chat-error-message');
  const retryButton = document.getElementById('chat-retry');
  const connectionStatus = document.getElementById('chat-connection-status');
  const roomSelect = document.getElementById('chat-room-select');
  const createRoomBtn = document.getElementById('chat-room-create-btn');
  const form = document.getElementById('chat-form');
  const sendBtn = document.getElementById('chat-send-btn');
  const input = document.getElementById('chat-input');
  const pruneBtn = document.getElementById('chat-prune');
  const pruneBtnDesktop = document.getElementById('chat-prune-desktop');
  const alertsBox = document.getElementById('chat-alerts');
  const typingIndicator = document.getElementById('typing-indicators');

  // State variables
  let currentRoom = '';
  let sendingInProgress = false;
  let lastFetchTime = 0;
  let fetchInterval = null;
  let isConnected = false;
  let failedAttempts = 0;
  const MAX_RETRY_ATTEMPTS = 5;
  
  // User info from server
  const csrfTokenElement = document.getElementById('chat-csrf-token');
  const canModerate = @json($canModerateChat);
  const canCreateRoom = @json($canCreateRoom || $canModerateChat);
  const currentUserName = @json(auth()->check() ? auth()->user()->name : null);
  const currentUserId = @json(auth()->check() ? auth()->id() : null);
  
  // Simple in-memory preview cache for session
  const linkPreviewCache = new Map();
  const pendingLinkPreview = new Map();

  // Utility functions
  function csrf() {
    // First try direct element value (which will be more reliable)
    if (csrfTokenElement && csrfTokenElement.value) {
      return csrfTokenElement.value;
    }
    
    // Fall back to meta tag
    const token = document.querySelector('meta[name="csrf-token"]');
    if (!token || !token.content) {
      console.error('CSRF token not found! This will cause API requests to fail');
      showError('Authentication token missing. Please reload the page.');
      return '';
    }
    return token.content;
  }
  
  function showLoading() {
    if (loadingIndicator) loadingIndicator.classList.remove('hidden');
    if (messagesContainer) messagesContainer.classList.add('hidden');
    if (errorContainer) errorContainer.classList.add('hidden');
  }
  
  function showMessages() {
    if (loadingIndicator) loadingIndicator.classList.add('hidden');
    if (messagesContainer) messagesContainer.classList.remove('hidden');
    if (errorContainer) errorContainer.classList.add('hidden');
  }
  
  function showError(message) {
    if (loadingIndicator) loadingIndicator.classList.add('hidden');
    if (messagesContainer) messagesContainer.classList.add('hidden');
    if (errorContainer) errorContainer.classList.remove('hidden');
    if (errorMessage) errorMessage.textContent = message || 'An error occurred';
    updateConnectionStatus('disconnected');
  }
  
  function updateConnectionStatus(status) {
    // Function to update a single status indicator
    const updateIndicator = (element) => {
      if (!element) return;
      
      // Remove existing classes
      element.className = 'inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-lg';
      const dot = element.querySelector('div');
      if (dot) dot.className = 'w-2 h-2 rounded-full mr-2';
      
      switch (status) {
        case 'connected':
          isConnected = true;
          element.classList.add('bg-orange-500/20', 'border', 'border-orange-500/30', 'text-orange-400');
          if (dot) dot.classList.add('bg-orange-400');
          element.textContent = '';
          element.appendChild(dot);
          element.appendChild(document.createTextNode('Live'));
          break;
        case 'connecting':
          isConnected = false;
          element.classList.add('bg-yellow-500/20', 'border', 'border-yellow-500/30', 'text-yellow-400');
          if (dot) dot.classList.add('bg-yellow-400');
          element.textContent = '';
          element.appendChild(dot);
          element.appendChild(document.createTextNode('Connecting...'));
          break;
        case 'disconnected':
        default:
          isConnected = false;
          element.classList.add('bg-red-500/20', 'border', 'border-red-500/30', 'text-red-400');
          if (dot) dot.classList.add('bg-red-400');
          element.textContent = '';
          element.appendChild(dot);
          element.appendChild(document.createTextNode('Disconnected'));
          break;
      }
    };
    
    // Update connection status indicator
    updateIndicator(connectionStatus);
  }
  
  function formatTime(timestamp) {
    if (!timestamp) return '';
    const date = new Date(timestamp);
    return date.toLocaleString();
  }
  
  function processMessageContent(text) {
    if (!text) return '';
    // Message text is untrusted: escape everything, then add mentions and links.
    const parts = String(text).split(/(https?:\/\/[^\s<>"']+)/g);
    return parts.map((part, i) => {
      if (i % 2 === 1) return createRichLink(part);
      return escapeHtml(part).replace(/(@\w+)/g, '<span class="text-orange-400 font-medium"></span>');
    }).join('');
  }
  
  function createRichLink(url) {
    // Check if it's an image
    if (isImageUrl(url)) {
      return createImageEmbed(url);
    }
    
    // Check if it's a YouTube video
    if (isYouTubeUrl(url)) {
      return createYouTubeEmbed(url);
    }
    
    // Check if it's Twitter/X
    if (isTwitterUrl(url)) {
      return createTwitterEmbed(url);
    }
    
    // Check if it's a forum link
    if (isForumUrl(url)) {
      return createForumPreview(url);
    }
    
    // Default link display
    return createDefaultLink(url);
  }
  
  function isImageUrl(url) {
    return /\.(jpg|jpeg|png|gif|webp|bmp|svg)(\?.*)?$/i.test(url);
  }
  
  function isYouTubeUrl(url) {
    return /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i.test(url);
  }
  
  function isTwitterUrl(url) {
    return /(?:twitter\.com|x\.com)\/\w+\/status\/\d+/i.test(url);
  }
  
  function isForumUrl(url) {
    const hostname = window.location.hostname;
    const isInternal = url.includes(hostname) || url.startsWith('/');
    // Match more internal URLs: topics, forums, servers, profiles, and main pages
    const isInternalPage = url.includes('/topics/') || url.includes('/forums/') || 
                          url.includes('/servers/') || url.includes('/profile/') ||
                          url.match(/\/(servers|forums)\/?$/) || url === '/' || 
                          url.match(/^https?:\/\/[^\/]+\/?$/);
    return isInternal && isInternalPage;
  }
  
  function createImageEmbed(url) {
    return `
      <div class="mt-2">
        <a href="${escapeHtml(url)}" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-xs block mb-1">${escapeHtml(truncateUrl(url))}</a>
        <img src="${escapeHtml(url)}" alt="" class="max-w-full max-h-48 rounded-lg border border-zinc-600 cursor-pointer hover:opacity-80 transition-opacity" loading="lazy">
      </div>
    `;
  }
  
  function createYouTubeEmbed(url) {
    const videoId = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i)?.[1];
    if (!videoId) return createDefaultLink(url);
    
    return `
      <div class="mt-2">
        <a href="${escapeHtml(url)}" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-xs block mb-1">${escapeHtml(truncateUrl(url))}</a>
        <div class="relative bg-zinc-800 rounded-lg border border-zinc-600 overflow-hidden">
          <img src="https://img.youtube.com/vi/${videoId}/mqdefault.jpg" alt="YouTube Video" class="w-full h-32 object-cover cursor-pointer hover:opacity-80 transition-opacity">
          <div class="absolute inset-0 flex items-center justify-center">
            <div class="bg-red-600 rounded-full w-12 h-12 flex items-center justify-center cursor-pointer hover:bg-red-700 transition-colors">
              <i class="material-icons text-white">play_arrow</i>
            </div>
          </div>
        </div>
      </div>
    `;
  }
  
  function createTwitterEmbed(url) {
    return `
      <div class="mt-2">
        <a href="${escapeHtml(url)}" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-xs block mb-1">${escapeHtml(truncateUrl(url))}</a>
        <div class="bg-zinc-800 rounded-lg border border-zinc-600 p-3 max-w-sm">
          <div class="flex items-center mb-2">
            <i class="fab fa-twitter text-blue-400 mr-2"></i>
            <span class="text-white font-medium text-sm">Twitter Post</span>
          </div>
          <p class="text-zinc-300 text-xs">Click to view on Twitter/X</p>
        </div>
      </div>
    `;
  }

  function createForumPreview(url) {
    // If we already have cached preview metadata, render it
    if (linkPreviewCache.has(url)) {
      const cached = linkPreviewCache.get(url);
      // If it's a failed request, return simple link
      if (cached.type === 'failed') {
        return `<a href="${escapeHtml(url)}" class="text-orange-400 hover:text-orange-300 underline font-medium" title="${escapeHtml(url)}">${escapeHtml(truncateUrl(url))}</a>`;
      }
      return renderForumPreviewFromMeta(url, cached);
    }

    // Generate a placeholder container with data-url attribute. We'll async replace.
    const safeId = 'lp_' + btoa(url).replace(/[^a-zA-Z0-9]/g,'');

    // Avoid duplicate fetch: track pending
    if (!pendingLinkPreview.has(url)) {
      pendingLinkPreview.set(url, true);
      // Defer fetch to allow DOM injection first
      setTimeout(() => fetchForumPreview(url, safeId), 10);
    }

    return `
      <div class="mt-2" id="${safeId}" data-link-preview="pending" data-url="${encodeURIComponent(url)}">
        <div class="bg-orange-900/10 border border-orange-600/20 rounded-lg p-2 animate-pulse">
          <div class="flex items-center">
            <i class="material-icons text-orange-400 mr-2 text-sm">forum</i>
            <span class="text-orange-400/70 text-sm">Loading preview...</span>
          </div>
          <div class="h-3 bg-orange-800/30 rounded mt-2 w-2/3"></div>
        </div>
      </div>`;
  }

  function renderForumPreviewFromMeta(url, meta) {
    if (!meta || meta.error) {
      return `<a href="${escapeHtml(url)}" class="text-orange-400 hover:text-orange-300 underline font-medium" title="${escapeHtml(url)}">${escapeHtml(truncateUrl(url))}</a>`;
    }

    const title = escapeHtml(meta.title || 'Unknown');
    const excerpt = meta.excerpt || meta.description ? escapeHtml(meta.excerpt || meta.description) : '';
    
    // Handle different preview types
    if (meta.type === 'server') {
      const isOnline = meta.is_online;
      const players = meta.players !== undefined && meta.max_players !== undefined ? `${meta.players}/${meta.max_players}` : '0/0';
      const mapInfo = meta.map ? escapeHtml(meta.map) : '';
      const gameType = meta.game_type ? escapeHtml(meta.game_type.toUpperCase()) : '';
      
      const statusIcon = isOnline ? 
        '<i class="material-icons text-green-400 !text-xs">radio_button_checked</i>' : 
        '<i class="material-icons text-red-400 !text-xs">radio_button_unchecked</i>';
      
      return `
      <div class="mt-2">
        <div class="bg-blue-900/20 border border-blue-600/30 rounded-lg p-2">
          <div class="flex items-start gap-2">
            <div class="flex-shrink-0 w-6 h-6 rounded bg-blue-700 flex items-center justify-center">
              <i class="material-icons text-white !text-sm">computer</i>
            </div>
            <div class="flex-1 min-w-0">
              <a href="${escapeHtml(url)}" class="text-blue-400 hover:text-blue-300 underline font-medium line-clamp-1" title="${title}">${title}</a>
              <div class="flex items-center gap-2 text-xs text-blue-300/70 mt-0.5">
                ${statusIcon}
                <span class="flex items-center gap-1">
                  <i class="material-icons !text-xs">people</i>
                  ${players}
                </span>
                ${mapInfo ? `<span class="flex items-center gap-1"><i class="material-icons !text-xs">map</i>${mapInfo}</span>` : ''}
                ${gameType ? `<span class="flex items-center gap-1"><i class="material-icons !text-xs">sports_esports</i>${gameType}</span>` : ''}
              </div>
              ${excerpt ? `<div class="text-xs text-blue-300/70 mt-1 line-clamp-1">${excerpt}</div>` : ''}
            </div>
          </div>
        </div>
      </div>`;
    }
    
    if (meta.type === 'profile') {
      const avatar = meta.user?.avatar_url || '/default-avatar.png';
      const userName = meta.user?.name ? escapeHtml(meta.user.name) : '';
      
      return `
      <div class="mt-2">
        <div class="bg-purple-900/20 border border-purple-600/30 rounded-lg p-2">
          <div class="flex items-start gap-2">
            <div class="flex-shrink-0 w-6 h-6 rounded bg-zinc-700 overflow-hidden">
              <img src="${escapeHtml(avatar)}" alt="${userName}" class="w-6 h-6 object-cover"/>
            </div>
            <div class="flex-1 min-w-0">
              <a href="${escapeHtml(url)}" class="text-purple-400 hover:text-purple-300 underline font-medium line-clamp-1 flex items-center gap-1" title="${title}">
                <i class="material-icons !text-sm">person</i>
                ${title}
              </a>
              ${excerpt ? `<div class="text-xs text-purple-300/70 mt-0.5 line-clamp-2">${excerpt}</div>` : ''}
            </div>
          </div>
        </div>
      </div>`;
    }
    
    if (meta.type === 'forum') {
      const topicsCount = meta.topics_count ? `${meta.topics_count} topics` : '';
      
      return `
      <div class="mt-2">
        <div class="bg-orange-900/20 border border-orange-600/30 rounded-lg p-2">
          <div class="flex items-start gap-2">
            <div class="flex-shrink-0 w-6 h-6 rounded bg-orange-700 flex items-center justify-center">
              <i class="material-icons text-white !text-sm">folder</i>
            </div>
            <div class="flex-1 min-w-0">
              <a href="${escapeHtml(url)}" class="text-orange-400 hover:text-orange-300 underline font-medium line-clamp-1" title="${title}">${title}</a>
              ${topicsCount ? `<div class="text-xs text-orange-300/70 mt-0.5">${topicsCount}</div>` : ''}
              ${excerpt ? `<div class="text-xs text-orange-300/70 mt-1 line-clamp-1">${excerpt}</div>` : ''}
            </div>
          </div>
        </div>
      </div>`;
    }
    
    if (meta.type === 'servers_list' || meta.type === 'forums_list' || meta.type === 'homepage') {
      const bgColor = meta.type === 'servers_list' ? 'blue' : meta.type === 'forums_list' ? 'emerald' : 'cyan';
      const iconName = meta.type === 'servers_list' ? 'computer' : meta.type === 'forums_list' ? 'folder' : 'home';
      
      return `
      <div class="mt-2">
        <div class="bg-${bgColor}-900/20 border border-${bgColor}-600/30 rounded-lg p-2">
          <div class="flex items-start gap-2">
            <div class="flex-shrink-0 w-6 h-6 rounded bg-${bgColor}-700 flex items-center justify-center">
              <i class="material-icons text-white !text-sm">${iconName}</i>
            </div>
            <div class="flex-1 min-w-0">
              <a href="${escapeHtml(url)}" class="text-${bgColor}-400 hover:text-${bgColor}-300 underline font-medium line-clamp-1" title="${title}">${title}</a>
              ${excerpt ? `<div class="text-xs text-${bgColor}-300/70 mt-0.5 line-clamp-1">${excerpt}</div>` : ''}
            </div>
          </div>
        </div>
      </div>`;
    }
    
    // Default: topic/post type
    const isPost = meta.type === 'post';
    const avatar = meta.user?.avatar_url || '/default-avatar.png';
    const userName = meta.user?.name ? escapeHtml(meta.user.name) : '';

    return `
    <div class="mt-2">
      <div class="bg-orange-900/20 border border-orange-600/30 rounded-lg p-2">
        <div class="flex items-start gap-2">
          <div class="flex-shrink-0 w-6 h-6 rounded bg-zinc-700 overflow-hidden">
            <img src="${escapeHtml(avatar)}" alt="${userName}" class="w-6 h-6 object-cover"/>
          </div>
          <div class="flex-1 min-w-0">
            <a href="${escapeHtml(url)}" class="text-orange-400 hover:text-orange-300 underline font-medium line-clamp-1" title="${title}">${title}</a>
            ${isPost && excerpt ? `<div class="text-xs text-orange-300/70 mt-0.5 line-clamp-2">${excerpt}</div>` : ''}
            ${!isPost && excerpt ? `<div class="text-xs text-orange-300/70 mt-0.5 line-clamp-1">${excerpt}</div>` : ''}
          </div>
        </div>
      </div>
    </div>`;
  }

  function truncateUrl(url) {
    return url.length > 60 ? url.substring(0,57) + '...' : url;
  }

  function escapeHtml(str) {
    return str ? String(str).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])) : '';
  }

  async function fetchForumPreview(url, elementId) {
    try {
      const endpoint = '/api/link-preview?url=' + encodeURIComponent(url);
      const res = await fetch(endpoint, { headers: { 'Accept':'application/json' }});
      if (!res.ok) throw new Error('HTTP '+res.status);
      const data = await res.json();
      linkPreviewCache.set(url, data);
      const el = document.getElementById(elementId);
      if (el) {
        el.outerHTML = renderForumPreviewFromMeta(url, data);
      }
    } catch (e) {
      // Cache failed requests to prevent repeated 404s
      const failedData = { type: 'failed', error: e.message };
      linkPreviewCache.set(url, failedData);
      
      // Only log first failure, not repeated attempts
      if (e.message.includes('404')) {
        console.debug('Preview not found (cached):', url);
      } else {
        console.warn('Preview fetch failed', e);
      }
      
      const el = document.getElementById(elementId);
      if (el) {
        el.outerHTML = `<a href="${escapeHtml(url)}" class="text-orange-400 hover:text-orange-300 underline font-medium" title="${escapeHtml(url)}">${escapeHtml(truncateUrl(url))}</a>`;
      }
    } finally {
      pendingLinkPreview.delete(url);
    }
  }
  
  function createDefaultLink(url) {
    let displayUrl = url;
    if (url.length > 50) {
      displayUrl = url.substring(0, 47) + '...';
    }
    
    return `<a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer" class="text-blue-400 hover:text-blue-300 underline break-all" title="${escapeHtml(url)}">${escapeHtml(displayUrl)}</a>`;
  }
  
  // Keep the old function for backward compatibility
  function highlightMentions(text) {
    return processMessageContent(text);
    
    return text;
  }
  
  function pushAlert(type, message, timeout = 5000) {
    if (!alertsBox) return;
    
    const alert = document.createElement('div');
    alert.className = 'flex items-center justify-between p-3 rounded-xl text-sm';
    
    // Style based on type
    if (type === 'error') {
      alert.classList.add('bg-red-500/20', 'border', 'border-red-500/30', 'text-red-400');
    } else if (type === 'success') {
      alert.classList.add('bg-orange-500/20', 'border', 'border-orange-500/30', 'text-orange-400');
    } else {
      alert.classList.add('bg-zinc-700/50', 'border', 'border-zinc-700', 'text-zinc-300');
    }
    
    // Alert content
    const content = document.createElement('div');
    content.textContent = message;
    alert.appendChild(content);
    
    // Close button
    const closeBtn = document.createElement('button');
    closeBtn.className = 'ml-3 text-zinc-400 hover:text-white transition-colors';
    closeBtn.innerHTML = '<i class="material-icons !text-base">close</i>';
    closeBtn.onclick = () => {
      alert.remove();
    };
    alert.appendChild(closeBtn);
    
    // Add to alerts box
    alertsBox.appendChild(alert);
    
    // Auto-remove after timeout
    if (timeout > 0) {
      setTimeout(() => {
        alert.classList.add('opacity-0', 'transition-opacity', 'duration-300');
        setTimeout(() => {
          alert.remove();
        }, 300);
      }, timeout);
    }
  }
  
  function populateRooms(rooms, selectedRoom = '') {
    if (!roomSelect || !Array.isArray(rooms)) return;
    
    // Save current selection
    const previousSelection = roomSelect.value;
    const newSelection = selectedRoom || previousSelection;
    
    // Clear existing options
    roomSelect.innerHTML = '<option value="">All Rooms</option>';
    
    // Add room options
    rooms.forEach(room => {
      if (!room || !room.slug) return;
      
      const option = document.createElement('option');
      option.value = room.slug;
      option.textContent = room.name;
      if (newSelection === room.slug) {
        option.selected = true;
      }
      roomSelect.appendChild(option);
    });
    
    // Update current room tracking
    currentRoom = roomSelect.value;
  }
  
  function renderMessages(messages) {
    if (!messagesContainer) return;
    
    // Store scroll position and check if user was at the bottom before update
    const isScrolledToBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 50;
    
    messagesContainer.innerHTML = '';
    
    if (!messages || messages.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'text-center py-8 text-zinc-500';
      empty.innerHTML = '<i class="material-icons !text-2xl mb-2 block">chat_bubble</i>No messages yet. Start the conversation!';
      messagesContainer.appendChild(empty);
      showMessages();
      return;
    }
    
    // Sort messages by creation time (oldest first)
    const sortedMessages = [...messages].sort((a, b) => {
      const aTime = new Date(a.created_at).getTime();
      const bTime = new Date(b.created_at).getTime();
      return aTime - bTime;
    });
    
    // Render each message
    sortedMessages.forEach(message => {
      renderMessage(message);
    });
    
    // Show messages container
    showMessages();
    
    // Scroll handling after rendering
    if (isScrolledToBottom) {
      messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
  }
  
  function renderMessage(message) {
    if (!message || !message.id || !messagesContainer) return;
    
    const messageElement = document.createElement('div');
    const mentionsMe = !!(currentUserName && message.content && message.content.toLowerCase().includes('@' + currentUserName.toLowerCase()));
    
    messageElement.className = `chat-message group flex items-start gap-2 p-2 rounded-lg hover:bg-zinc-800/30 transition-all duration-200 ` + 
      (mentionsMe ? 'bg-orange-500/10 ring-1 ring-orange-500/30' : '');
    messageElement.dataset.messageId = message.id;

    // Compact avatar
    const avatarWrap = document.createElement('div');
    avatarWrap.className = 'flex-shrink-0';
    
    const avatarImg = document.createElement('img');
    avatarImg.src = message.user?.avatar_url || '/default-avatar.png';
    avatarImg.alt = message.user?.name || 'Unknown';
    avatarImg.className = 'w-6 h-6 rounded-md bg-zinc-800';
    avatarWrap.appendChild(avatarImg);
    
    messageElement.appendChild(avatarWrap);
    
    // Message content container
    const contentContainer = document.createElement('div');
    contentContainer.className = 'flex-1 min-w-0';
    
    // Header line with name, time, and room
    const headerLine = document.createElement('div');
    headerLine.className = 'flex items-center gap-2 mb-0.5';
    
    // User name - clickable link to profile
    const nameLink = document.createElement('a');
    nameLink.className = 'font-medium text-sm hover:underline flex-shrink-0';
    nameLink.href = `/profile/${message.user?.name || 'Unknown'}`;
    
    // Use styled name if available, otherwise fall back to colored name
    if (message.user?.styled_name) {
      nameLink.innerHTML = message.user.styled_name;
    } else if (message.user?.group_color) {
      nameLink.style.color = message.user.group_color;
      nameLink.textContent = message.user?.name || 'Unknown';
    } else {
      nameLink.className += ' text-white';
      nameLink.textContent = message.user?.name || 'Unknown';
    }
    headerLine.appendChild(nameLink);
    
    // Message timestamp
    const timeSpan = document.createElement('span');
    timeSpan.className = 'text-xs text-zinc-500 flex-shrink-0';
    timeSpan.textContent = message.created_human || formatTime(message.created_at);
    headerLine.appendChild(timeSpan);
    
    // Room indicator for messages in a specific room when viewing "All Rooms"
    if (!currentRoom && message.room) {
      const roomBadge = document.createElement('span');
      roomBadge.className = 'text-xs px-1 py-0.5 rounded bg-zinc-700/50 text-zinc-400 flex-shrink-0';
      roomBadge.textContent = '#' + message.room;
      headerLine.appendChild(roomBadge);
    }
    
    contentContainer.appendChild(headerLine);
    
    // Message text content - DON'T TRIM, show full content
    const contentDiv = document.createElement('div');
    contentDiv.className = 'text-sm text-zinc-200 break-words leading-relaxed';
    contentDiv.innerHTML = processMessageContent(message.content);
    contentContainer.appendChild(contentDiv);
    
    // Compact likes and actions row
    const actionsRow = document.createElement('div');
    actionsRow.className = 'flex items-center justify-between mt-1 opacity-0 group-hover:opacity-100 transition-opacity';
    
    const leftActions = document.createElement('div');
    leftActions.className = 'flex items-center gap-1';
    
    // Add likes indicator if message has likes
    if (message.likes_count > 0) {
      const likesIndicator = document.createElement('button');
      likesIndicator.className = 'flex items-center text-xs text-rose-400/80 likes-indicator hover:text-rose-300 px-1 py-0.5 rounded';
      likesIndicator.setAttribute('title', 'View who liked this message');
      likesIndicator.dataset.messageId = message.id;
      likesIndicator.innerHTML = `<i class="material-icons !text-xs mr-0.5">favorite</i>${message.likes_count}`;
      likesIndicator.addEventListener('click', showLikesModal);
      leftActions.appendChild(likesIndicator);
    }
    
    actionsRow.appendChild(leftActions);
    
    contentContainer.appendChild(actionsRow);
    const rightActions = document.createElement('div');
    rightActions.className = 'flex items-center gap-1';
    
    // Reply button
    if (input) { // Only show if user can reply
      const replyBtn = document.createElement('button');
      replyBtn.className = 'text-zinc-400 hover:text-orange-400 p-0.5 rounded text-xs';
      replyBtn.innerHTML = '<i class="material-icons !text-xs">reply</i>';
      replyBtn.addEventListener('click', (e) => {
        e.preventDefault();
        addMention(message.user?.name || 'Unknown');
      });
      rightActions.appendChild(replyBtn);
      
      // Like button
      const likeBtn = document.createElement('button');
      const isLiked = message.is_liked_by_me;
      likeBtn.className = `p-0.5 rounded text-xs ${isLiked ? 'text-rose-400 hover:text-rose-300' : 'text-zinc-400 hover:text-rose-400'}`;
      likeBtn.innerHTML = `<i class="material-icons !text-xs">${isLiked ? 'favorite' : 'favorite_border'}</i>`;
      
      // Like action
      likeBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        if (!isConnected) return; // Don't allow if not connected
        
        try {
          const res = await fetch(`/chat/messages/${message.id}/like`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
          });
          
          if (res.ok) {
            const data = await res.json();
            // Update the like button
            likeBtn.innerHTML = `<i class="material-icons !text-xs">${data.is_liked ? 'favorite' : 'favorite_border'}</i>`;
            likeBtn.className = `p-0.5 rounded text-xs ${data.is_liked ? 'text-rose-400 hover:text-rose-300' : 'text-zinc-400 hover:text-rose-400'}`;
            
            // Update likes indicator
            const likesIndicator = leftActions.querySelector('.likes-indicator');
            if (data.likes_count > 0) {
              if (likesIndicator) {
                likesIndicator.innerHTML = `<i class="material-icons !text-xs mr-0.5">favorite</i>${data.likes_count}`;
              } else {
                const newLikesIndicator = document.createElement('button');
                newLikesIndicator.className = 'flex items-center text-xs text-rose-400/80 likes-indicator hover:text-rose-300 px-1 py-0.5 rounded';
                newLikesIndicator.setAttribute('title', 'View who liked this message');
                newLikesIndicator.dataset.messageId = message.id;
                newLikesIndicator.innerHTML = `<i class="material-icons !text-xs mr-0.5">favorite</i>${data.likes_count}`;
                newLikesIndicator.addEventListener('click', showLikesModal);
                leftActions.appendChild(newLikesIndicator);
              }
            } else if (likesIndicator) {
              likesIndicator.remove();
            }
          }
        } catch (err) {
          console.error('Error toggling like:', err);
        }
      });
      
      rightActions.appendChild(likeBtn);
    }
    
    // Delete button (for moderators or own messages)
    if (canModerate || message.user?.id === currentUserId) {
      const delBtn = document.createElement('button');
      delBtn.className = 'text-zinc-400 hover:text-red-400 p-0.5 rounded text-xs';
      delBtn.innerHTML = '<i class="material-icons !text-xs">delete</i>';
      delBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        if (confirm('Delete this message?')) {
          try {
            const res = await fetch(`/chat/messages/${message.id}`, { 
              method: 'DELETE', 
              headers: { 'X-CSRF-TOKEN': csrf() } 
            });
            
            if (res.ok) {
              loadMessages();
              pushAlert('success', 'Message deleted');
            } else {
              pushAlert('error', 'Failed to delete message');
            }
          } catch (err) {
            console.error('Error deleting message:', err);
            pushAlert('error', 'Error deleting message');
          }
        }
      });
      rightActions.appendChild(delBtn);
    }
    
    actionsRow.appendChild(rightActions);
    messageElement.appendChild(contentContainer);
    messagesContainer.appendChild(messageElement);
  }
  
  // Add @mention to input
  function addMention(username) {
    if (!input || !username) return;
    
    // Add @ mention to input if not already present
    if (username && username !== 'Unknown' && !input.value.includes('@' + username)) {
      const currentText = input.value.trim();
      
      if (currentText.length > 0) {
        // If there's existing text, add a space and then the mention
        input.value = currentText + (currentText.endsWith(' ') ? '' : ' ') + '@' + username + ' ';
      } else {
        // No text yet, just add the mention
        input.value = '@' + username + ' ';
      }
    }
    
    // Focus the input for immediate typing
    input.focus();
  }
  
  // API Communication
  async function loadMessages() {
    try {
      // Only show loading indicator on first load or after errors
      if (!messagesContainer.childElementCount || messagesContainer.classList.contains('hidden')) {
        showLoading();
      }
      
      updateConnectionStatus('connecting');
      
      const url = '/chat/messages' + (currentRoom ? ('?room=' + encodeURIComponent(currentRoom)) : '');
      const res = await fetch(url, {
        headers: { 'X-CSRF-TOKEN': csrf() },
        cache: 'no-store' // Prevent caching to ensure fresh data
      });
      
      if (!res.ok) {
        failedAttempts++;
        
        if (failedAttempts >= MAX_RETRY_ATTEMPTS) {
          clearInterval(fetchInterval);
          showError(`Failed to load messages (${res.status}): ${res.statusText}`);
          return;
        }
        
        showError(`Error loading messages (${res.status}). Retrying...`);
        return;
      }
      
      // Reset failure counter on success
      failedAttempts = 0;
      
      const data = await res.json();
      lastFetchTime = Date.now();
      
      if (Array.isArray(data)) {
        // Legacy data structure (just array of messages)
        renderMessages(data);
      } else {
        // New data structure { rooms:[], messages:[], room: {...}|null }
        if (data.rooms) {
          populateRooms(data.rooms, data.room?.slug || '');
        }
        renderMessages(data.messages || []);
      }
      
      // Update connection status to Live/Connected
      updateConnectionStatus('connected');
      
      showMessages();
    } catch (e) {
      console.error('Chat loading error:', e);
      failedAttempts++;
      
      if (failedAttempts >= MAX_RETRY_ATTEMPTS) {
        clearInterval(fetchInterval);
        showError(`Failed to load messages: ${e.message}`);
        return;
      }
      
      showError(`Error connecting to chat: ${e.message}. Retrying...`);
    }
  }
  
  async function sendMessage(e) {
    if (e) e.preventDefault();
    if (!input || sendingInProgress || !csrf()) return;
    
    const text = (input.value || '').trim();
    if (!text) return;
    
    // Save text for potential error recovery
    const originalText = text;
    
    // Disable form during send
    sendingInProgress = true;
    if (sendBtn) {
      sendBtn.disabled = true;
      sendBtn.classList.add('opacity-70');
    }
    
    // Clear input immediately for better UX
    input.value = '';
    
    try {
      const res = await fetch('/chat/messages', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf(),
          'Cache-Control': 'no-cache, no-store'
        },
        body: JSON.stringify({
          content: originalText,
          room: currentRoom || null,
          // No parent_id now, since we've removed threading
        })
      });
      
      if (res.ok) {
        // Message sent successfully, focus input for next message
        if (input) input.focus();
        
        // Load new messages with a delay to ensure server processing is complete
        setTimeout(loadMessages, 500);
      } else {
        // On error, restore the original text
        if (input) input.value = originalText;
        
        // Show error message
        const errorData = await res.json().catch(() => ({ error: `Error ${res.status}` }));
        pushAlert('error', errorData.error || 'Failed to send message');
      }
    } catch (err) {
      console.error('Error sending message:', err);
      
      // Restore original text on error
      if (input) input.value = originalText;
      
      pushAlert('error', 'Error sending message: Network problem');
    } finally {
      sendingInProgress = false;
      if (sendBtn) {
        sendBtn.disabled = false;
        sendBtn.classList.remove('opacity-70');
      }
    }
  }
  
  // Event listeners
  if (form) {
    form.addEventListener('submit', sendMessage);
  }
  
  if (input) {
    // Auto-resize textarea
    function autoResize() {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight, 120) + 'px'; // Max 5 lines
    }
    
    // Send on Enter, new line on Shift+Enter
    input.addEventListener('keydown', function(e) {
      if (e.key === 'Enter') {
        if (!e.shiftKey) {
          e.preventDefault();
          sendMessage();
        }
      }
    });
    
    // Auto-resize on input
    input.addEventListener('input', function() {
      autoResize();
    });
    
    // Initial resize
    autoResize();
  }
  
  if (retryButton) {
    retryButton.addEventListener('click', function() {
      loadMessages();
    });
  }
  
  if (roomSelect) {
    roomSelect.addEventListener('change', function() {
      currentRoom = this.value;
      loadMessages();
    });
  }
  
  // Function to prune messages
  const pruneMessages = async function() {
    if (!confirm('Delete all chat messages in the current view?')) return;
    
    try {
      const url = '/chat/messages' + (currentRoom ? ('?room=' + encodeURIComponent(currentRoom)) : '');
      const res = await fetch(url, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf() }
      });
      
      if (res.ok) {
        loadMessages();
        pushAlert('success', 'Chat messages pruned');
      } else {
        const data = await res.json().catch(() => ({ error: 'Error pruning chat' }));
        pushAlert('error', data.error || 'Failed to prune chat messages');
      }
    } catch (err) {
      console.error('Error pruning chat:', err);
      pushAlert('error', 'Error pruning chat: ' + err.message);
    }
  };

  // Add event listeners to both prune buttons
  if (pruneBtn) {
    pruneBtn.addEventListener('click', pruneMessages);
  }
  
  if (pruneBtnDesktop) {
    pruneBtnDesktop.addEventListener('click', pruneMessages);
  }
  
  if (createRoomBtn) {
    createRoomBtn.addEventListener('click', function() {
      const name = prompt('Enter room name:');
      if (!name || !name.trim()) return;
      
      const slug = prompt('Enter room URL slug (letters, numbers, hyphens only):', 
        name.trim().toLowerCase().replace(/[^a-z0-9-]/g, '-').replace(/-+/g, '-'));
      
      if (!slug || !slug.trim()) return;
      
      createRoom(name.trim(), slug.trim());
    });
    
    async function createRoom(name, slug) {
      try {
        const res = await fetch('/chat/rooms', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf()
          },
          body: JSON.stringify({ name, slug })
        });
        
        if (res.ok) {
          const data = await res.json();
          pushAlert('success', 'Room created');
          loadMessages();
          
          // Select the new room
          if (data && data.slug && roomSelect) {
            const option = document.createElement('option');
            option.value = data.slug;
            option.textContent = data.name;
            option.selected = true;
            roomSelect.appendChild(option);
            currentRoom = data.slug;
          }
        } else {
          const data = await res.json().catch(() => ({ error: 'Error creating room' }));
          pushAlert('error', data.error || 'Failed to create room');
        }
      } catch (err) {
        console.error('Error creating room:', err);
        pushAlert('error', 'Error creating room: ' + err.message);
      }
    }
  }
  
  // Initialize chat
  // Likes modal elements
  const likesModal = document.getElementById('chat-likes-modal');
  const likesBackdrop = document.getElementById('chat-likes-backdrop');
  const likesClose = document.getElementById('chat-likes-close');
  const likesTitle = document.getElementById('chat-likes-title');
  const likesList = document.getElementById('chat-likes-list');
  const likesLoading = document.getElementById('chat-likes-loading');
  const likesError = document.getElementById('chat-likes-error');
  const likesEmpty = document.getElementById('chat-likes-empty');
  
  // Show likes modal
  function showLikesModal(e) {
    e.stopPropagation(); // Prevent clicking through to parent links
    e.preventDefault();
    
    if (!likesModal) return;
    
    const messageId = this.dataset.messageId;
    if (!messageId) return;
    
    // Show the modal
    likesModal.classList.remove('hidden');
    
    // Reset states
    if (likesList) likesList.classList.add('hidden');
    if (likesEmpty) likesEmpty.classList.add('hidden');
    if (likesError) likesError.classList.add('hidden');
    if (likesLoading) likesLoading.classList.remove('hidden');
    
    // Load likes data
    fetch(`/chat/messages/${messageId}/likes`, {
      headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
    })
      .then(response => {
        if (!response.ok) {
          throw new Error('Failed to load likes');
        }
        return response.json();
      })
      .then(data => {
        if (likesLoading) likesLoading.classList.add('hidden');
        
        if (likesTitle) {
          likesTitle.textContent = `Likes (${data.likes_count})`;
        }
        
        if (!data.users || data.users.length === 0) {
          if (likesEmpty) likesEmpty.classList.remove('hidden');
          return;
        }
        
        if (likesList) {
          // Clear previous list
          likesList.innerHTML = '';
          
          // Add users to list
          data.users.forEach(user => {
            const userItem = document.createElement('a');
            userItem.href = user.url;
            userItem.className = 'flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-700 transition-colors';
            
            // User avatar
            const avatar = document.createElement('img');
            avatar.src = user.avatar || '/images/default-avatar.jpg';
            avatar.alt = user.name;
            avatar.className = 'w-8 h-8 rounded-full';
            userItem.appendChild(avatar);
            
            // User name with group color if available
            const name = document.createElement('div');
            name.className = 'font-medium';
            
            // Use styled name if available, otherwise fall back to colored name
            if (user.styled_name) {
              name.innerHTML = user.styled_name;
            } else if (user.group_color) {
              name.style.color = user.group_color;
              name.textContent = user.name;
            } else {
              name.className += ' text-white';
              name.textContent = user.name;
            }
            userItem.appendChild(name);
            
            likesList.appendChild(userItem);
          });
          
          likesList.classList.remove('hidden');
        }
      })
      .catch(error => {
        console.error('Error loading likes:', error);
        if (likesLoading) likesLoading.classList.add('hidden');
        if (likesError) likesError.classList.remove('hidden');
      });
  }
  
  // Close modal events
  if (likesClose) {
    likesClose.addEventListener('click', () => {
      likesModal.classList.add('hidden');
    });
  }
  
  if (likesBackdrop) {
    likesBackdrop.addEventListener('click', () => {
      likesModal.classList.add('hidden');
    });
  }
  
  // Close modal on escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && likesModal && !likesModal.classList.contains('hidden')) {
      likesModal.classList.add('hidden');
    }
  });
  
  // Function to check for new messages - simple refresh using loadMessages
  function checkForNewMessages() {
    loadMessages();
  }
  
  function initChat() {
    // Load initial messages
    loadMessages();
    
    // Set up auto-refresh interval (every 5s)
    fetchInterval = setInterval(() => {
      if (isConnected && !sendingInProgress) {
        checkForNewMessages();
      }
    }, 5000);
    
    // Clean up on page unload
    window.addEventListener('beforeunload', () => {
      if (fetchInterval) clearInterval(fetchInterval);
    });
  }
  
  // Start the chat when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initChat);
  } else {
    initChat();
  }
})();
</script>
@else
<div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 text-center">
  <i class="material-icons text-zinc-500 !text-2xl mb-3">lock</i>
  <h2 class="text-xl font-bold text-white mb-2">Chat Restricted</h2>
  <p class="text-zinc-400">You don't have permission to view the chat.</p>
</div>
@endif
