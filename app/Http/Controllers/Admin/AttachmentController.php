<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    /**
     * Display attachment management dashboard
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $filterType = $request->get('type');
        $filterApproval = $request->get('approval');

        $attachments = Attachment::with(['user', 'attachable'])
            ->when($search, function ($query, $search) {
                // Grouped so the OR conditions don't bypass the other filters.
                $query->where(function ($q) use ($search) {
                    $q->where('original_filename', 'like', "%{$search}%")
                      ->orWhere('mime_type', 'like', "%{$search}%")
                      ->orWhereHas('user', function ($u) use ($search) {
                          $u->where('name', 'like', "%{$search}%");
                      });
                });
            })
            ->when($filterType, function ($query, $type) {
                $query->where('mime_type', 'like', "{$type}%");
            })
            ->when($filterApproval !== null, function ($query) use ($filterApproval) {
                $query->where('is_approved', (bool) $filterApproval);
            })
            ->latest()
            ->paginate(20);

        // Get statistics
        $stats = [
            'total' => Attachment::count(),
            'pending_approval' => Attachment::where('is_approved', false)->count(),
            'total_size' => Attachment::sum('file_size'),
            'today_uploads' => Attachment::whereDate('created_at', today())->count(),
        ];

        $groups = Group::ordered()->get();

        return view('admin.attachments.index', compact('attachments', 'stats', 'groups', 'search', 'filterType', 'filterApproval'));
    }

    /**
     * Show attachment details
     */
    public function show(Attachment $attachment)
    {
        $attachment->load(['user', 'attachable']);
        
        return view('admin.attachments.show', compact('attachment'));
    }

    /**
     * Approve attachment
     */
    public function approve(Attachment $attachment)
    {
        $attachment->update(['is_approved' => true]);

        return back()->with('success', 'Attachment approved successfully.');
    }

    /**
     * Reject/unapprove attachment
     */
    public function reject(Attachment $attachment)
    {
        $attachment->update(['is_approved' => false]);

        return back()->with('success', 'Attachment rejected.');
    }

    /**
     * Delete attachment
     */
    public function destroy(Attachment $attachment)
    {
        // Delete file from storage
        $attachment->deleteFile();

        // Delete attachment record
        $attachment->delete();

        return back()->with('success', 'Attachment deleted successfully.');
    }

    /**
     * Bulk actions
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:approve,reject,delete',
            'attachments' => 'required|array',
            'attachments.*' => 'exists:attachments,id'
        ]);

        $attachments = Attachment::whereIn('id', $request->attachments)->get();
        $count = 0;

        foreach ($attachments as $attachment) {
            switch ($request->action) {
                case 'approve':
                    $attachment->update(['is_approved' => true]);
                    $count++;
                    break;
                    
                case 'reject':
                    $attachment->update(['is_approved' => false]);
                    $count++;
                    break;
                    
                case 'delete':
                    $attachment->deleteFile();
                    $attachment->delete();
                    $count++;
                    break;
            }
        }

        $action = ucfirst($request->action);
        return back()->with('success', "{$action}d {$count} attachments successfully.");
    }

    /**
     * Show group permission settings
     */
    public function permissions()
    {
        $groups = Group::ordered()->get();
        
        return view('admin.attachments.permissions', compact('groups'));
    }

    /**
     * Update group permissions
     */
    public function updatePermissions(Request $request, Group $group)
    {
        $validated = $request->validate([
            'can_upload_attachments' => 'boolean',
            'can_download_attachments' => 'boolean',
            'can_delete_own_attachments' => 'boolean',
            'can_delete_any_attachments' => 'boolean',
            'max_attachment_size' => 'integer|min:0',
            'max_attachments_per_post' => 'integer|min:0',
            'daily_attachment_quota' => 'integer|min:0',
            'allowed_attachment_types' => 'array',
            'blocked_attachment_types' => 'array',
            'attachments_require_approval' => 'boolean',
            'allowed_attachment_types.*' => 'string|max:20',
            'blocked_attachment_types.*' => 'string|max:20',
        ]);

        // Unchecked checkboxes are absent from the request: treat them as false.
        foreach (['can_upload_attachments', 'can_download_attachments', 'can_delete_own_attachments',
                  'can_delete_any_attachments', 'attachments_require_approval'] as $flag) {
            $validated[$flag] = $request->boolean($flag);
        }

        // Only the validated attachment fields; never the whole request.
        $group->forceFill($validated)->save();

        return back()->with('success', "Attachment permissions updated for {$group->name}.");
    }

    /**
     * Cleanup old temporary attachments
     */
    public function cleanup()
    {
        $deleted = Attachment::cleanupTemporary();

        return back()->with('success', "Cleaned up {$deleted} temporary attachments.");
    }

    /**
     * Storage usage statistics
     */
    public function storage()
    {
        // Get storage usage by type
        $usageByType = Attachment::selectRaw('
                SUBSTRING_INDEX(mime_type, "/", 1) as type,
                COUNT(*) as count,
                SUM(file_size) as total_size
            ')
            ->groupBy('type')
            ->get();

        // Get storage usage by month
        $usageByMonth = Attachment::selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as month,
                COUNT(*) as count,
                SUM(file_size) as total_size
            ')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get();

        // Get top uploaders
        $topUploaders = Attachment::selectRaw('
                user_id,
                COUNT(*) as upload_count,
                SUM(file_size) as total_size
            ')
            ->with('user:id,name')
            ->groupBy('user_id')
            ->orderBy('total_size', 'desc')
            ->limit(10)
            ->get();

        return view('admin.attachments.storage', compact(
            'usageByType', 
            'usageByMonth', 
            'topUploaders'
        ));
    }

    /**
     * Format bytes helper
     */
    private function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
