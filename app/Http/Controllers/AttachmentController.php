<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Upload a new attachment
     */
    public function upload(Request $request)
    {
        $user = Auth::user();
        
        // Check if user can upload attachments
        if (!$user || !$user->canUploadAttachments()) {
            return response()->json(['error' => 'You do not have permission to upload attachments.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file',
            'attachable_type' => 'required|string|in:App\\Models\\Topic,App\\Models\\Post,App\\Models\\Message',
            'attachable_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $file = $request->file('file');
        
        // Validate file size
        $maxSize = $user->getMaxAttachmentSize();
        if ($file->getSize() > $maxSize) {
            return response()->json(['error' => "File size exceeds maximum allowed size of " . $this->formatBytes($maxSize) . "."], 422);
        }

        // Validate daily quota
        if (!$user->hasAttachmentQuotaRemaining($file->getSize())) {
            $quota = $user->getDailyAttachmentQuota();
            $used = $user->getTodayAttachmentUsage();
            return response()->json(['error' => "Daily quota exceeded. Used " . $this->formatBytes($used) . " of " . $this->formatBytes($quota) . "."], 422);
        }

        // Validate MIME type
        $mimeType = $file->getMimeType();
        if (!$user->canUploadMimeType($mimeType)) {
            return response()->json(['error' => 'File type not allowed.'], 422);
        }

        // Check for executable files
        $dangerousExtensions = ['exe', 'bat', 'cmd', 'com', 'pif', 'scr', 'vbs', 'js', 'jar', 'sh'];
        $extension = strtolower($file->getClientOriginalExtension());
        
        if (in_array($extension, $dangerousExtensions) && !$user->canUploadExecutableFiles()) {
            return response()->json(['error' => 'Executable files are not allowed.'], 422);
        }

        // Verify the attachable exists and user has permission to attach to it
        $attachableType = $request->input('attachable_type');
        $attachableId = $request->input('attachable_id');
        
        $attachable = $attachableType::find($attachableId);
        if (!$attachable) {
            return response()->json(['error' => 'Target not found.'], 404);
        }

        // Check permissions (user must own the content or have admin permissions)
        if (!$this->canAttachTo($user, $attachable)) {
            return response()->json(['error' => 'You cannot attach files to this content.'], 403);
        }

        // Check attachment limit per post
        $existingCount = $attachable->attachments()->count();
        $maxAttachments = $user->getMaxAttachmentsPerPost();
        if ($existingCount >= $maxAttachments) {
            return response()->json(['error' => "Maximum of {$maxAttachments} attachments per post allowed."], 422);
        }

        try {
            // Generate file hash for duplicate detection
            $fileContent = $file->get();
            $fileHash = hash('sha256', $fileContent);
            
            // Check for duplicates
            $existingAttachment = Attachment::where('file_hash', $fileHash)
                ->where('attachable_type', $attachableType)
                ->where('attachable_id', $attachableId)
                ->first();
                
            if ($existingAttachment) {
                return response()->json(['error' => 'This file has already been uploaded.'], 422);
            }

            // Generate unique filename
            $originalName = $file->getClientOriginalName();
            $storedName = Str::uuid() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
            
            // Determine file path structure
            $datePath = date('Y/m');
            $filePath = "attachments/{$datePath}/{$storedName}";

            // Store file securely
            Storage::disk('private')->put($filePath, $fileContent);

            // Create attachment record
            $attachment = Attachment::create([
                'attachable_type' => $attachableType,
                'attachable_id' => $attachableId,
                'user_id' => $user->id,
                'original_filename' => $originalName,
                'stored_filename' => $storedName,
                'file_path' => $filePath,
                'mime_type' => $mimeType,
                'file_size' => $file->getSize(),
                'file_hash' => $fileHash,
                'metadata' => $this->extractMetadata($file, $mimeType),
                'is_virus_scanned' => $user->canBypassVirusScan(),
                'is_approved' => !$user->attachmentRequiresApproval(),
                'is_temporary' => false,
            ]);

            // TODO: Queue virus scanning if not bypassed
            if (!$user->canBypassVirusScan()) {
                // Queue virus scan job here
            }

            return response()->json([
                'success' => true,
                'attachment' => [
                    'id' => $attachment->id,
                    'filename' => $attachment->original_filename,
                    'size' => $attachment->human_file_size,
                    'url' => $attachment->url,
                    'icon' => $attachment->icon_class,
                    'is_image' => $attachment->is_image,
                    'is_approved' => $attachment->is_approved,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to upload file: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Download an attachment
     */
    public function download(Attachment $attachment)
    {
        $user = Auth::user();

        // Check if user exists and can download attachments
        if (!$user || !$user->canDownloadAttachments()) {
            abort(403, 'You do not have permission to download attachments.');
        }

        // Check if attachment is approved
        if (!$attachment->is_approved && $attachment->user_id !== $user->id && !$user->canDeleteAnyAttachments()) {
            abort(403, 'This attachment is pending approval.');
        }

        // Check access to parent content
        if (!$this->canAccessAttachment($user, $attachment)) {
            abort(403, 'You cannot access this attachment.');
        }

        // Check if file exists
        if (!$attachment->fileExists()) {
            abort(404, 'File not found.');
        }

        // Increment download count
        $attachment->incrementDownloadCount();

        $filePath = $attachment->file_path;
        $fileName = $attachment->original_filename;

        return new StreamedResponse(function () use ($filePath) {
            $stream = Storage::disk('private')->readStream($filePath);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Content-Length' => $attachment->file_size,
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Delete an attachment
     */
    public function destroy(Attachment $attachment)
    {
        $user = Auth::user();

        if (!$user || !$user->canDeleteAttachment($attachment)) {
            return response()->json(['error' => 'You do not have permission to delete this attachment.'], 403);
        }

        try {
            // Delete file from storage
            $attachment->deleteFile();

            // Delete attachment record
            $attachment->delete();

            return response()->json(['success' => true, 'message' => 'Attachment deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete attachment: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get attachments for a specific content
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'attachable_type' => 'required|string|in:App\\Models\\Topic,App\\Models\\Post,App\\Models\\Message',
            'attachable_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $attachableType = $request->input('attachable_type');
        $attachableId = $request->input('attachable_id');

        $attachable = $attachableType::find($attachableId);
        if (!$attachable) {
            return response()->json(['error' => 'Content not found.'], 404);
        }

        $user = Auth::user();
        if (!$this->canAccessAttachment($user, null, $attachable)) {
            return response()->json(['error' => 'You cannot access these attachments.'], 403);
        }

        $attachments = $attachable->approvedAttachments()
            ->orderBy('created_at')
            ->get()
            ->map(function ($attachment) use ($user) {
                return [
                    'id' => $attachment->id,
                    'filename' => $attachment->original_filename,
                    'size' => $attachment->human_file_size,
                    'url' => $attachment->url,
                    'icon' => $attachment->icon_class,
                    'is_image' => $attachment->is_image,
                    'download_count' => $attachment->download_count,
                    'uploaded_at' => $attachment->created_at->format('M j, Y'),
                    'can_delete' => $user && $user->canDeleteAttachment($attachment),
                ];
            });

        return response()->json(['attachments' => $attachments]);
    }

    /**
     * Check if user can attach files to the given content
     */
    private function canAttachTo(User $user, $attachable): bool
    {
        // Users can attach to their own content
        if (isset($attachable->user_id) && $attachable->user_id === $user->id) {
            return true;
        }

        // Admins can attach to any content
        if ($user->canDeleteAnyAttachments()) {
            return true;
        }

        // For messages in conversations, check if user is participant
        if ($attachable instanceof \App\Models\Message) {
            return $attachable->conversation->participants()->where('users.id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Check if user can access an attachment
     */
    private function canAccessAttachment(User $user, ?Attachment $attachment = null, $attachable = null): bool
    {
        $target = $attachment ? $attachment->attachable : $attachable;

        // For private messages, check if user is participant
        if ($target instanceof \App\Models\Message) {
            return $target->conversation->participants()->where('users.id', $user->id)->exists();
        }

        // For forum content, check if user can view the forum/topic
        // This would integrate with your existing forum permission system
        return true; // Simplified for now
    }

    /**
     * Extract metadata from uploaded file
     */
    private function extractMetadata($file, string $mimeType): array
    {
        $metadata = [];

        try {
            if (Str::startsWith($mimeType, 'image/')) {
                $imageInfo = getimagesize($file->getPathname());
                if ($imageInfo) {
                    $metadata['width'] = $imageInfo[0];
                    $metadata['height'] = $imageInfo[1];
                }
            }
        } catch (\Exception $e) {
            // Ignore metadata extraction errors
        }

        return $metadata;
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
