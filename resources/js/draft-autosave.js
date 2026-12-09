/**
 * Draft autosave functionality for forms
 * Works with the server-side draft API endpoints
 */

class DraftAutoSave {
  constructor(options = {}) {
    this.options = Object.assign({
      key: null,               // Required: Unique draft key (e.g. "post.reply.123")
      form: null,              // Required: Form element or selector
      field: 'textarea',       // Field to watch (selector)
      interval: 5000,          // Save interval in ms
      clearOnSubmit: true,     // Clear draft on form submit
      statusElement: null,     // Element to show status updates (selector)
      onLoad: null,            // Callback when draft is loaded
      onSave: null,            // Callback when draft is saved
      debug: false             // Enable debug logging
    }, options);
    
    this.form = this.options.form instanceof HTMLElement ? 
      this.options.form : 
      document.querySelector(this.options.form);
      
    if (!this.form) {
      this.log('Form not found:', this.options.form);
      return;
    }
    
    this.field = this.form.querySelector(this.options.field);
    if (!this.field) {
      this.log('Field not found:', this.options.field);
      return;
    }
    
    this.statusElement = this.options.statusElement ? 
      (typeof this.options.statusElement === 'string' ? 
        document.querySelector(this.options.statusElement) : 
        this.options.statusElement) : 
      null;
    
    this.key = this.options.key;
    this.dirty = false;
    this.lastContent = '';
    this.timer = null;
    this.lastSaveTime = null;
    
    this.init();
  }
  
  log(...args) {
    if (this.options.debug) {
      console.debug('[Draft]', ...args);
    }
  }
  
  async init() {
    this.log('Initializing draft autosave for', this.key);
    
    // Check for CSRF token
    if (!this.getCsrfToken()) {
      this.log('CSRF token not found');
      return;
    }
    
    // Load existing draft
    await this.load();
    
    // Set up event listeners
    this.field.addEventListener('input', () => this.dirty = true);
    
    if (this.options.clearOnSubmit) {
      this.form.addEventListener('submit', async (e) => {
        this.log('Form submitted, clearing draft');
        try {
          await this.delete();
        } catch (err) {
          this.log('Error deleting draft', err);
        }
      });
    }
    
    // Handle page unload
    window.addEventListener('beforeunload', () => {
      if (this.dirty && navigator.sendBeacon) {
        this.log('Page unloading with unsaved changes, using beacon');
        const data = new FormData();
        data.append('key', this.key);
        data.append('content', this.field.value || '');
        data.append('_token', this.getCsrfToken());
        navigator.sendBeacon('/drafts', data);
      }
    });
    
    // Start save timer
    this.startTimer();
  }
  
  startTimer() {
    if (this.timer) {
      clearInterval(this.timer);
    }
    this.timer = setInterval(() => this.save(), this.options.interval);
    this.log('Save timer started:', this.options.interval + 'ms');
  }
  
  getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : null;
  }
  
  showStatus(message, isError = false) {
    if (this.statusElement) {
      this.statusElement.textContent = message;
      this.statusElement.classList.toggle('text-red-500', isError);
      this.statusElement.classList.toggle('text-emerald-500', !isError);
      this.statusElement.classList.remove('opacity-0');
      
      // Fade out after 3 seconds
      clearTimeout(this.statusTimeout);
      this.statusTimeout = setTimeout(() => {
        this.statusElement.classList.add('opacity-0');
      }, 3000);
    }
  }
  
  async load() {
    try {
      this.log('Loading draft for', this.key);
      const res = await fetch(`/drafts?key=${encodeURIComponent(this.key)}`);
      
      if (!res.ok) {
        this.log('Failed to load draft:', res.status);
        return;
      }
      
      const data = await res.json();
      
      if (data && data.exists && data.content) {
        // Only load if field is empty or if explicitly told to overwrite
        if (!this.field.value || this.options.forceLoad) {
          this.log('Draft found, loading content');
          this.field.value = data.content;
          this.lastContent = data.content;
          this.showStatus('Draft loaded');
          
          if (typeof this.options.onLoad === 'function') {
            this.options.onLoad(data.content, data);
          }
        } else {
          this.log('Field already has content, not loading draft');
        }
      } else {
        this.log('No draft found');
      }
    } catch (err) {
      this.log('Error loading draft:', err);
    }
  }
  
  async save() {
    if (!this.dirty || !this.field) {
      return;
    }
    
    const content = this.field.value || '';
    
    if (content === this.lastContent) {
      this.dirty = false;
      return;
    }
    
    this.log('Saving draft...');
    
    try {
      const res = await fetch('/drafts', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': this.getCsrfToken()
        },
        body: JSON.stringify({
          key: this.key,
          content: content
        })
      });
      
      if (res.ok) {
        const data = await res.json();
        this.lastContent = content;
        this.dirty = false;
        this.lastSaveTime = new Date();
        this.log('Draft saved successfully');
        this.showStatus('Draft saved');
        
        if (typeof this.options.onSave === 'function') {
          this.options.onSave(content, data);
        }
      } else {
        this.log('Failed to save draft:', res.status);
        this.showStatus('Failed to save draft', true);
      }
    } catch (err) {
      this.log('Error saving draft:', err);
      this.showStatus('Error saving draft', true);
    }
  }
  
  async delete() {
    try {
      const res = await fetch('/drafts', {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': this.getCsrfToken()
        },
        body: JSON.stringify({
          key: this.key
        })
      });
      
      if (res.ok) {
        this.log('Draft deleted successfully');
        this.lastContent = '';
        this.dirty = false;
      } else {
        this.log('Failed to delete draft:', res.status);
      }
    } catch (err) {
      this.log('Error deleting draft:', err);
    }
  }
  
  // Force a save immediately
  forceSave() {
    this.dirty = true;
    return this.save();
  }
  
  // Destroy instance, clear timers
  destroy() {
    if (this.timer) {
      clearInterval(this.timer);
      this.timer = null;
    }
    
    if (this.statusTimeout) {
      clearTimeout(this.statusTimeout);
    }
    
    this.log('Draft autosave destroyed');
  }
}

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = DraftAutoSave;
}