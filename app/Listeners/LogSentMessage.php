<?php

namespace App\Listeners;

use App\Models\MailLog;
use Illuminate\Mail\Events\MessageSent;

class LogSentMessage
{
    public function handle(MessageSent $event)
    {
        $message = $event->message;

        MailLog::create([
            'to_email' => $this->formatAddress($message->getTo()),
            'from_email' => $this->formatAddress($message->getFrom()),
            'subject' => $message->getSubject(),
            'body' => $this->extractBody($message),
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    private function formatAddress($addresses)
    {
        if (empty($addresses)) {
            return null;
        }

        return collect($addresses)->map(function ($address) {
            return $address->getAddress();
        })->implode(', ');
    }

    /**
     * Extract a usable HTML body from various message implementations.
     */
    private function extractBody($message)
    {
        try {
            if (is_object($message)) {
                if (method_exists($message, 'getHtmlBody')) {
                    return $message->getHtmlBody() ?: '';
                }
                if (method_exists($message, 'getBody')) {
                    $body = $message->getBody();
                    if (is_string($body)) {
                        return $body;
                    }
                    if (is_object($body) && method_exists($body, 'toString')) {
                        return $body->toString();
                    }
                }

                // Symfony Mime Email and other objects can be cast to string
                return (string) $message;
            }

            return (string) $message;
        } catch (\Throwable $e) {
            return '';
        }
    }
}
