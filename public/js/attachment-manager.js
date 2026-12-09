/**
 * Attachment Upload Handler
 * Handles file uploads for topics, posts, and private messages
 */
class AttachmentManager {
    constructor(options = {}) {
        this.options = {
            maxFileSize: 5 * 1024 * 1024, // 5MB default
            maxFiles: 5,
            allowedTypes: [
                'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
                'application/pdf', 'text/plain',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip', 'application/x-rar-compressed',
                'audio/mpeg', 'audio/wav', 'video/mp4'
            ],
            uploadUrl: '/attachments/upload',
            deleteUrl: '/attachments',
            listUrl: '/attachments',
            ...options
        };
        
        this.attachments = [];
        this.uploadQueue = [];
        this.isUploading = false;
        
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.createUploadInterface();
    }

    setupEventListeners() {
        // Handle drag and drop
        document.addEventListener('dragover', (e) => {
            e.preventDefault();
            this.highlightDropZone();
        });

        document.addEventListener('dragleave', (e) => {
            e.preventDefault();
            this.unhighlightDropZone();
        });

        document.addEventListener('drop', (e) => {
            e.preventDefault();
            this.unhighlightDropZone();
            
            const files = Array.from(e.dataTransfer.files);
            this.handleFiles(files);
        });
    }

    createUploadInterface() {
        const container = document.getElementById('attachment-container');
        if (!container) return;

        container.innerHTML = `
            <div class="attachment-uploader bg-zinc-800/50 rounded-lg p-4 mb-4">
                <div class="flex items-center gap-4 mb-3">
                    <h3 class="text-white font-medium">Attachments</h3>
                    <span class="text-xs text-zinc-400" id="attachment-count">0/${this.options.maxFiles}</span>
                </div>
                
                <div class="drop-zone border-2 border-dashed border-zinc-600 rounded-lg p-6 text-center hover:border-emerald-500 transition-colors cursor-pointer" 
                     id="drop-zone">
                    <i class="fas fa-cloud-upload-alt text-2xl text-zinc-400 mb-2"></i>
                    <p class="text-zinc-300 mb-2">Drop files here or click to browse</p>
                    <p class="text-xs text-zinc-500">
                        Max ${this.formatBytes(this.options.maxFileSize)} per file, ${this.options.maxFiles} files total
                    </p>
                    <input type="file" id="file-input" multiple class="hidden" accept="${this.getAcceptString()}">
                </div>

                <div class="attachment-list mt-4" id="attachment-list">
                    <!-- Attachments will be displayed here -->
                </div>

                <div class="upload-progress mt-3 hidden" id="upload-progress">
                    <div class="bg-zinc-700 rounded-full h-2">
                        <div class="bg-emerald-500 h-2 rounded-full transition-all duration-300" id="progress-bar" style="width: 0%"></div>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1" id="progress-text">Uploading...</p>
                </div>
            </div>
        `;

        // Setup click handlers
        document.getElementById('drop-zone').addEventListener('click', () => {
            document.getElementById('file-input').click();
        });

        document.getElementById('file-input').addEventListener('change', (e) => {
            const files = Array.from(e.target.files);
            this.handleFiles(files);
        });
    }

    handleFiles(files) {
        // Validate file count
        if (this.attachments.length + files.length > this.options.maxFiles) {
            this.showError(`Maximum ${this.options.maxFiles} files allowed`);
            return;
        }

        // Validate each file
        const validFiles = [];
        for (const file of files) {
            if (this.validateFile(file)) {
                validFiles.push(file);
            }
        }

        if (validFiles.length > 0) {
            this.uploadFiles(validFiles);
        }
    }

    validateFile(file) {
        // Check file size
        if (file.size > this.options.maxFileSize) {
            this.showError(`File "${file.name}" is too large. Maximum size is ${this.formatBytes(this.options.maxFileSize)}.`);
            return false;
        }

        // Check file type
        if (!this.options.allowedTypes.includes(file.type)) {
            this.showError(`File type "${file.type}" is not allowed for "${file.name}".`);
            return false;
        }

        return true;
    }

    async uploadFiles(files) {
        if (this.isUploading) return;
        
        this.isUploading = true;
        this.showProgress();

        const attachableType = document.querySelector('[data-attachable-type]')?.dataset.attachableType;
        const attachableId = document.querySelector('[data-attachable-id]')?.dataset.attachableId;

        if (!attachableType || !attachableId) {
            this.showError('Cannot determine target for attachments');
            this.hideProgress();
            this.isUploading = false;
            return;
        }

        let completed = 0;
        const total = files.length;

        for (const file of files) {
            try {
                const formData = new FormData();
                formData.append('file', file);
                formData.append('attachable_type', attachableType);
                formData.append('attachable_id', attachableId);

                const response = await fetch(this.options.uploadUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const result = await response.json();

                if (response.ok && result.success) {
                    this.addAttachment(result.attachment);
                } else {
                    this.showError(result.error || 'Upload failed');
                }

            } catch (error) {
                this.showError(`Failed to upload ${file.name}: ${error.message}`);
            }

            completed++;
            this.updateProgress((completed / total) * 100);
        }

        this.hideProgress();
        this.isUploading = false;
        this.updateAttachmentCount();
    }

    addAttachment(attachment) {
        this.attachments.push(attachment);
        this.renderAttachments();
    }

    async deleteAttachment(attachmentId) {
        try {
            const response = await fetch(`${this.options.deleteUrl}/${attachmentId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (response.ok && result.success) {
                this.attachments = this.attachments.filter(a => a.id !== attachmentId);
                this.renderAttachments();
                this.updateAttachmentCount();
            } else {
                this.showError(result.error || 'Delete failed');
            }

        } catch (error) {
            this.showError(`Failed to delete attachment: ${error.message}`);
        }
    }

    renderAttachments() {
        const container = document.getElementById('attachment-list');
        if (!container) return;

        if (this.attachments.length === 0) {
            container.innerHTML = '';
            return;
        }

        container.innerHTML = `
            <h4 class="text-sm text-zinc-300 mb-3">Attached Files (${this.attachments.length})</h4>
            <div class="space-y-2">
                ${this.attachments.map(attachment => this.renderAttachment(attachment)).join('')}
            </div>
        `;

        // Setup delete handlers
        container.querySelectorAll('.delete-attachment').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const attachmentId = parseInt(btn.dataset.attachmentId);
                if (confirm('Are you sure you want to delete this attachment?')) {
                    this.deleteAttachment(attachmentId);
                }
            });
        });
    }

    renderAttachment(attachment) {
        return `
            <div class="flex items-center gap-3 bg-zinc-700/50 rounded-lg p-3">
                <i class="${attachment.icon} text-zinc-400"></i>
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-white truncate">${attachment.filename}</p>
                    <p class="text-xs text-zinc-400">${attachment.size}</p>
                </div>
                <div class="flex items-center gap-2">
                    ${attachment.is_image ? `
                        <button type="button" class="text-emerald-400 hover:text-emerald-300 text-xs" 
                                onclick="window.open('${attachment.url}', '_blank')">
                            Preview
                        </button>
                    ` : ''}
                    <a href="${attachment.url}" class="text-blue-400 hover:text-blue-300 text-xs" target="_blank">
                        Download
                    </a>
                    <button type="button" class="delete-attachment text-red-400 hover:text-red-300 text-xs" 
                            data-attachment-id="${attachment.id}">
                        Delete
                    </button>
                </div>
            </div>
        `;
    }

    updateAttachmentCount() {
        const counter = document.getElementById('attachment-count');
        if (counter) {
            counter.textContent = `${this.attachments.length}/${this.options.maxFiles}`;
        }
    }

    showProgress() {
        const progress = document.getElementById('upload-progress');
        if (progress) {
            progress.classList.remove('hidden');
        }
    }

    hideProgress() {
        const progress = document.getElementById('upload-progress');
        if (progress) {
            progress.classList.add('hidden');
        }
    }

    updateProgress(percentage) {
        const bar = document.getElementById('progress-bar');
        const text = document.getElementById('progress-text');
        
        if (bar) bar.style.width = `${percentage}%`;
        if (text) text.textContent = `Uploading... ${Math.round(percentage)}%`;
    }

    highlightDropZone() {
        const dropZone = document.getElementById('drop-zone');
        if (dropZone) {
            dropZone.classList.add('border-emerald-500', 'bg-emerald-500/10');
        }
    }

    unhighlightDropZone() {
        const dropZone = document.getElementById('drop-zone');
        if (dropZone) {
            dropZone.classList.remove('border-emerald-500', 'bg-emerald-500/10');
        }
    }

    showError(message) {
        // Create or update error notification
        let errorDiv = document.getElementById('attachment-error');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.id = 'attachment-error';
            errorDiv.className = 'bg-red-500/20 border border-red-500/50 text-red-300 px-4 py-2 rounded-lg mb-4';
            
            const container = document.getElementById('attachment-container');
            if (container) {
                container.insertBefore(errorDiv, container.firstChild);
            }
        }

        errorDiv.textContent = message;
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            if (errorDiv) errorDiv.remove();
        }, 5000);
    }

    formatBytes(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    getAcceptString() {
        return this.options.allowedTypes.join(',');
    }

    // Load existing attachments for editing
    async loadAttachments(attachableType, attachableId) {
        try {
            const response = await fetch(`${this.options.listUrl}?attachable_type=${attachableType}&attachable_id=${attachableId}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (response.ok && result.attachments) {
                this.attachments = result.attachments;
                this.renderAttachments();
                this.updateAttachmentCount();
            }

        } catch (error) {
            console.error('Failed to load attachments:', error);
        }
    }
}

// Export for use in other scripts
window.AttachmentManager = AttachmentManager;