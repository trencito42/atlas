<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class MailLogController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin.access']);
    }

    /**
     * Display mail logs with filtering options
     */
    public function index(Request $request)
    {
        $query = MailLog::query()->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'failed') {
                $query->failed();
            } elseif ($request->status === 'successful') {
                $query->successful();
            } else {
                $query->where('status', $request->status);
            }
        }

        // Search by email or subject
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('to_email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('from_email', 'like', "%{$search}%");
            });
        }

        $mailLogs = $query->paginate(50);

        $stats = [
            'total' => MailLog::count(),
            'sent' => MailLog::where('status', 'sent')->count(),
            'failed' => MailLog::failed()->count(),
            'queued' => MailLog::where('status', 'queued')->count(),
        ];

        return view('admin.mail-logs.index', compact('mailLogs', 'stats'));
    }

    /**
     * Show detailed view of a specific mail log
     */
    public function show(MailLog $mailLog)
    {
        return view('admin.mail-logs.show', compact('mailLog'));
    }

    /**
     * Mark an email as bounced manually
     */
    public function markAsBounced(Request $request, MailLog $mailLog)
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $mailLog->markAsBounced($request->reason);

        return redirect()->back()->with('success', 'Email marked as bounced.');
    }

    /**
     * Resend a failed email
     */
    public function resend(MailLog $mailLog)
    {
        if (!$mailLog->canBeResent()) {
            return redirect()->back()->with('error', 'This email cannot be resent.');
        }

        try {
            // Create a simple mail class to resend the email
            Mail::raw($mailLog->body, function ($message) use ($mailLog) {
                $message->to($mailLog->to_email)
                       ->subject('[RESENT] ' . $mailLog->subject)
                       ->from($mailLog->from_email ?: config('mail.from.address'));
            });

            // Create new log entry for the resent email
            MailLog::create([
                'to_email' => $mailLog->to_email,
                'from_email' => $mailLog->from_email,
                'subject' => '[RESENT] ' . $mailLog->subject,
                'body' => $mailLog->body,
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            return redirect()->back()->with('success', 'Email has been resent successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to resend email', [
                'mail_log_id' => $mailLog->id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()->with('error', 'Failed to resend email: ' . $e->getMessage());
        }
    }

    /**
     * Bulk resend failed emails
     */
    public function bulkResend(Request $request)
    {
        $request->validate([
            'mail_log_ids' => 'required|array',
            'mail_log_ids.*' => 'exists:mail_logs,id'
        ]);

        $mailLogs = MailLog::whereIn('id', $request->mail_log_ids)->failed()->get();
        $successCount = 0;
        $failCount = 0;

        foreach ($mailLogs as $mailLog) {
            try {
                Mail::raw($mailLog->body, function ($message) use ($mailLog) {
                    $message->to($mailLog->to_email)
                           ->subject('[BULK RESENT] ' . $mailLog->subject)
                           ->from($mailLog->from_email ?: config('mail.from.address'));
                });

                MailLog::create([
                    'to_email' => $mailLog->to_email,
                    'from_email' => $mailLog->from_email,
                    'subject' => '[BULK RESENT] ' . $mailLog->subject,
                    'body' => $mailLog->body,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                $successCount++;
            } catch (\Exception $e) {
                $failCount++;
                Log::error('Failed to bulk resend email', [
                    'mail_log_id' => $mailLog->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $message = "Bulk resend completed. Success: {$successCount}, Failed: {$failCount}";
        return redirect()->back()->with('success', $message);
    }

    /**
     * Delete old mail logs
     */
    public function cleanup(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|min:1|max:365'
        ]);

        $cutoffDate = now()->subDays($request->days);
        $deletedCount = MailLog::where('created_at', '<', $cutoffDate)->delete();

        return redirect()->back()->with('success', "Deleted {$deletedCount} mail logs older than {$request->days} days.");
    }
}
