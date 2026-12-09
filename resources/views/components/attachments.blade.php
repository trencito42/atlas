@props(['attachments' => null, 'editable' => false])

@if($editable && auth()->check() && auth()->user()->canUploadAttachments())
    <!-- Attachment Upload Interface -->
    <div class="attachment-upload-section">
        <div class="border-2 border-dashed border-zinc-700 rounded-lg p-6 text-center hover:border-zinc-600 transition-colors" 
             id="attachment-drop-zone">
            <input type="file" 
                   id="attachment-files" 
                   name="attachments[]" 
                   multiple 
                   accept="image/*,.pdf,.doc,.docx,.txt,.zip"
                   class="hidden">
            <label for="attachment-files" class="cursor-pointer">
                <div class="flex flex-col items-center gap-3">
                    <i class="material-icons text-3xl text-zinc-500">attach_file</i>
                    <div class="text-sm text-zinc-300">
                        <span class="font-medium">Click to upload files</span> or drag and drop
                    </div>
                    <div class="text-xs text-zinc-500">
                        Max {{ auth()->user()->getMaxAttachmentsPerPost() }} files, 
                        {{ number_format(auth()->user()->getMaxAttachmentSize() / 1024 / 1024, 1) }}MB each
                    </div>
                </div>
            </label>
        </div>
        
        <div id="attachment-preview" class="mt-4 space-y-2"></div>
        <div id="attachment-errors" class="mt-2 text-red-400 text-sm hidden"></div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const maxFileSize = {{ auth()->user()->getMaxAttachmentSize() }};
            const maxFiles = {{ auth()->user()->getMaxAttachmentsPerPost() }};
            const fileInput = document.getElementById('attachment-files');
            const dropZone = document.getElementById('attachment-drop-zone');
            const preview = document.getElementById('attachment-preview');
            const errors = document.getElementById('attachment-errors');
            let selectedFiles = [];

            function showError(message) {
                errors.textContent = message;
                errors.classList.remove('hidden');
                setTimeout(() => errors.classList.add('hidden'), 5000);
            }

            function formatBytes(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }

            function updatePreview() {
                preview.innerHTML = '';
                selectedFiles.forEach((file, index) => {
                    const item = document.createElement('div');
                    item.className = 'flex items-center gap-3 p-3 bg-zinc-800/50 rounded-lg';
                    item.innerHTML = `
                        <i class="material-icons text-zinc-400">insert_drive_file</i>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-white truncate">${file.name}</div>
                            <div class="text-xs text-zinc-500">${formatBytes(file.size)}</div>
                        </div>
                        <button type="button" class="text-red-400 hover:text-red-300 p-1" onclick="removeFile(${index})">
                            <i class="material-icons text-sm">close</i>
                        </button>
                    `;
                    preview.appendChild(item);
                });
            }

            function validateFiles(files) {
                const fileArray = Array.from(files);
                const validFiles = [];
                
                if (selectedFiles.length + fileArray.length > maxFiles) {
                    showError(`You can only upload ${maxFiles} files maximum.`);
                    return [];
                }

                for (const file of fileArray) {
                    if (file.size > maxFileSize) {
                        showError(`File "${file.name}" is too large. Maximum size: ${formatBytes(maxFileSize)}`);
                        continue;
                    }
                    validFiles.push(file);
                }

                return validFiles;
            }

            function addFiles(files) {
                const validFiles = validateFiles(files);
                selectedFiles.push(...validFiles);
                updateFileInput();
                updatePreview();
            }

            function updateFileInput() {
                const dt = new DataTransfer();
                selectedFiles.forEach(file => dt.items.add(file));
                fileInput.files = dt.files;
            }

            window.removeFile = function(index) {
                selectedFiles.splice(index, 1);
                updateFileInput();
                updatePreview();
            };

            // File input change
            fileInput.addEventListener('change', (e) => {
                addFiles(e.target.files);
            });

            // Drag and drop
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('border-orange-500', 'bg-orange-500/5');
            });

            dropZone.addEventListener('dragleave', (e) => {
                e.preventDefault();
                dropZone.classList.remove('border-orange-500', 'bg-orange-500/5');
            });

            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('border-orange-500', 'bg-orange-500/5');
                addFiles(e.dataTransfer.files);
            });
        });
    </script>
    @endpush
@endif

@if(!empty($attachments) && $attachments->count() > 0)
    <!-- Display Attachments -->
    <div class="attachments-display mt-4">
        <h4 class="text-sm font-medium text-zinc-300 mb-3 flex items-center gap-2">
            <i class="material-icons mr-1">attach_file</i>
            Attachments ({{ $attachments->count() }})
        </h4>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($attachments as $attachment)
                <div class="attachment-item bg-zinc-800/50 rounded-lg p-3 flex items-center gap-3 hover:bg-zinc-800/70 transition-colors">
                    <!-- File Icon -->
                    <div class="flex-shrink-0">
                        <i class="material-icons text-xl {{ $attachment->is_image ? 'text-blue-400' : ($attachment->is_document ? 'text-green-400' : 'text-zinc-400') }}">
                            {{ $attachment->is_image ? 'image' : ($attachment->is_document ? 'description' : 'insert_drive_file') }}
                        </i>
                    </div>
                    
                    <!-- File Info -->
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-white truncate" title="{{ $attachment->original_filename }}">
                            {{ $attachment->original_filename }}
                        </p>
                        <div class="flex items-center gap-3 text-xs text-zinc-400 mt-1">
                            <span>{{ $attachment->human_file_size }}</span>
                            @if($attachment->download_count > 0)
                                <span>{{ $attachment->download_count }} downloads</span>
                            @endif
                            <span>{{ $attachment->created_at->format('M j, Y') }}</span>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex items-center gap-2">
                        @if($attachment->is_image)
                            <!-- Image Preview -->
                            <button type="button" 
                                    class="text-blue-400 hover:text-blue-300 text-xs px-2 py-1 rounded transition-colors"
                                    onclick="openImagePreview('{{ $attachment->url }}', '{{ $attachment->original_filename }}')"
                                    title="Preview">
                                <i class="material-icons text-sm">visibility</i>
                            </button>
                        @endif
                        
                        <!-- Download -->
                        <a href="{{ $attachment->url }}" 
                           class="text-orange-400 hover:text-orange-300 text-xs px-2 py-1 rounded transition-colors inline-flex items-center gap-1"
                           title="Download"
                           target="_blank">
                            <i class="material-icons text-sm">download</i>
                            <span class="hidden sm:inline">Download</span>
                        </a>
                        
                        @if(auth()->check() && auth()->user()->canDeleteAttachment($attachment))
                            <!-- Delete -->
                            <button type="button" 
                                    class="text-red-400 hover:text-red-300 text-xs px-2 py-1 rounded transition-colors"
                                    onclick="deleteAttachment({{ $attachment->id }})"
                                    title="Delete">
                                <i class="material-icons text-sm">delete</i>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Image Preview Modal -->
    <div id="image-preview-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="relative max-w-4xl max-h-full">
            <button type="button" 
                    class="absolute -top-10 right-0 text-white hover:text-gray-300 text-xl"
                    onclick="closeImagePreview()">
                <i class="material-icons">close</i>
            </button>
            <img id="preview-image" class="max-w-full max-h-full rounded-lg shadow-2xl" alt="">
            <div id="preview-filename" class="text-center text-white mt-2 text-sm"></div>
        </div>
    </div>

    @push('scripts')
    <script>
        function openImagePreview(url, filename) {
            const modal = document.getElementById('image-preview-modal');
            const image = document.getElementById('preview-image');
            const filenameEl = document.getElementById('preview-filename');
            
            image.src = url;
            image.alt = filename;
            filenameEl.textContent = filename;
            modal.classList.remove('hidden');
            
            // Close on background click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeImagePreview();
                }
            });
            
            // Close on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeImagePreview();
                }
            });
        }
        
        function closeImagePreview() {
            const modal = document.getElementById('image-preview-modal');
            modal.classList.add('hidden');
        }
        
        async function deleteAttachment(attachmentId) {
            if (!confirm('Are you sure you want to delete this attachment?')) {
                return;
            }
            
            try {
                const response = await fetch(`/attachments/${attachmentId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const result = await response.json();
                
                if (response.ok && result.success) {
                    // Reload page to reflect changes
                    window.location.reload();
                } else {
                    alert(result.error || 'Failed to delete attachment');
                }
                
            } catch (error) {
                alert('Failed to delete attachment: ' + error.message);
            }
        }
    </script>
    @endpush
@endif