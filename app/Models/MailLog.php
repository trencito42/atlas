<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailLog extends Model
{
    protected $fillable = [
        'to_email',
        'from_email',
        'subject',
        'body',
        'status',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public static function logMail($to, $from, $subject, $body, $status = 'queued')
    {
        return self::create([
            'to_email' => $to,
            'from_email' => $from,
            'subject' => $subject,
            'body' => $body,
            'status' => $status,
        ]);
    }

    /**
     * Mark this mail as failed with error message
     */
    public function markAsFailed($errorMessage)
    {
        return $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Mark this mail as bounced (delivered but rejected by recipient server)
     */
    public function markAsBounced($bounceReason)
    {
        return $this->update([
            'status' => 'bounced',
            'error_message' => $bounceReason,
        ]);
    }

    /**
     * Scope for failed emails
     */
    public function scopeFailed($query)
    {
        return $query->whereIn('status', ['failed', 'bounced']);
    }

    /**
     * Scope for successful emails
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'sent');
    }

    /**
     * Check if this email can be resent
     */
    public function canBeResent()
    {
        return in_array($this->status, ['failed', 'bounced']);
    }
}
