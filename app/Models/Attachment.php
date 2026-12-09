<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Attachment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'user_id',
        'original_filename',
        'stored_filename',
        'file_path',
        'mime_type',
        'file_size',
        'file_hash',
        'metadata',
        'is_virus_scanned',
        'is_approved',
        'is_temporary',
        'download_count',
        'last_downloaded_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_virus_scanned' => 'boolean',
        'is_approved' => 'boolean',
        'is_temporary' => 'boolean',
        'download_count' => 'integer',
        'last_downloaded_at' => 'datetime',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the owning attachable model (Topic, Post, Message, etc.)
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the user who uploaded this attachment
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the full file path for storage operations
     */
    public function getFullFilePathAttribute(): string
    {
        return $this->file_path;
    }

    /**
     * Get the public URL for the attachment (through secure controller)
     */
    public function getUrlAttribute(): string
    {
        return route('attachments.download', ['attachment' => $this->id]);
    }

    /**
     * Get human readable file size
     */
    public function getHumanFileSizeAttribute(): string
    {
        return $this->formatBytes($this->file_size);
    }

    /**
     * Check if attachment is an image
     */
    public function getIsImageAttribute(): bool
    {
        return Str::startsWith($this->mime_type, 'image/');
    }

    /**
     * Check if attachment is a video
     */
    public function getIsVideoAttribute(): bool
    {
        return Str::startsWith($this->mime_type, 'video/');
    }

    /**
     * Check if attachment is an audio file
     */
    public function getIsAudioAttribute(): bool
    {
        return Str::startsWith($this->mime_type, 'audio/');
    }

    /**
     * Check if attachment is a document
     */
    public function getIsDocumentAttribute(): bool
    {
        $documentTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
            'text/csv',
        ];

        return in_array($this->mime_type, $documentTypes);
    }

    /**
     * Get the file extension
     */
    public function getExtensionAttribute(): string
    {
        return pathinfo($this->original_filename, PATHINFO_EXTENSION);
    }

    /**
     * Get icon class based on file type
     */
    public function getIconClassAttribute(): string
    {
        if ($this->is_image) {
            return 'fas fa-image';
        } elseif ($this->is_video) {
            return 'fas fa-video';
        } elseif ($this->is_audio) {
            return 'fas fa-music';
        } elseif ($this->is_document) {
            if ($this->mime_type === 'application/pdf') {
                return 'fas fa-file-pdf';
            } elseif (Str::contains($this->mime_type, 'word')) {
                return 'fas fa-file-word';
            } elseif (Str::contains($this->mime_type, 'excel') || Str::contains($this->mime_type, 'spreadsheet')) {
                return 'fas fa-file-excel';
            } elseif (Str::contains($this->mime_type, 'powerpoint') || Str::contains($this->mime_type, 'presentation')) {
                return 'fas fa-file-powerpoint';
            } else {
                return 'fas fa-file-alt';
            }
        } else {
            return 'fas fa-file';
        }
    }

    /**
     * Increment download count
     */
    public function incrementDownloadCount(): void
    {
        $this->increment('download_count');
        $this->update(['last_downloaded_at' => now()]);
    }

    /**
     * Check if file exists in storage
     */
    public function fileExists(): bool
    {
        return Storage::disk('private')->exists($this->file_path);
    }

    /**
     * Delete file from storage
     */
    public function deleteFile(): bool
    {
        if ($this->fileExists()) {
            return Storage::disk('private')->delete($this->file_path);
        }
        return true;
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Scope for approved attachments only
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope for temporary attachments (drafts)
     */
    public function scopeTemporary($query)
    {
        return $query->where('is_temporary', true);
    }

    /**
     * Scope for permanent attachments
     */
    public function scopePermanent($query)
    {
        return $query->where('is_temporary', false);
    }

    /**
     * Clean up old temporary attachments
     */
    public static function cleanupTemporary(int $olderThanHours = 24): int
    {
        $cutoff = now()->subHours($olderThanHours);
        $attachments = static::temporary()
            ->where('created_at', '<', $cutoff)
            ->get();

        $deleted = 0;
        foreach ($attachments as $attachment) {
            $attachment->deleteFile();
            $attachment->forceDelete();
            $deleted++;
        }

        return $deleted;
    }

    /**
     * Create attachment from uploaded file
     */
    public static function createFromUpload($file, $attachable, $user)
    {
        // Validate file size
        $maxSize = $user->getMaxAttachmentSize();
        if ($file->getSize() > $maxSize) {
            return false;
        }

        // Validate MIME type
        $mimeType = $file->getMimeType();
        if (!$user->canUploadMimeType($mimeType)) {
            return false;
        }

        // Check attachment limit per post
        $existingCount = $attachable->attachments()->count();
        $maxAttachments = $user->getMaxAttachmentsPerPost();
        if ($existingCount >= $maxAttachments) {
            return false;
        }

        try {
            // Generate file hash for duplicate detection
            $fileContent = $file->get();
            $fileHash = hash('sha256', $fileContent);
            
            // Check for duplicates
            $existingAttachment = static::where('file_hash', $fileHash)
                ->where('attachable_type', get_class($attachable))
                ->where('attachable_id', $attachable->id)
                ->first();
                
            if ($existingAttachment) {
                return false;
            }

            // Generate unique filename
            $originalName = $file->getClientOriginalName();
            $extension = strtolower($file->getClientOriginalExtension());
            $storedName = Str::uuid() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
            
            // Determine file path structure
            $datePath = date('Y/m');
            $filePath = "attachments/{$datePath}/{$storedName}";

            // Store file securely
            Storage::disk('private')->put($filePath, $fileContent);

            // Create attachment record
            $attachment = static::create([
                'attachable_type' => get_class($attachable),
                'attachable_id' => $attachable->id,
                'user_id' => $user->id,
                'original_filename' => $originalName,
                'stored_filename' => $storedName,
                'file_path' => $filePath,
                'mime_type' => $mimeType,
                'file_size' => $file->getSize(),
                'file_hash' => $fileHash,
                'metadata' => [],
                'is_virus_scanned' => $user->canBypassVirusScan(),
                'is_approved' => !$user->attachmentRequiresApproval(),
                'is_temporary' => false,
            ]);

            return $attachment;

        } catch (\Exception $e) {
            return false;
        }
    }
}
