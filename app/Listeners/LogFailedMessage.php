<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageFailed;
use App\Models\MailLog;

class LogFailedMessage
{
    public function handle(MessageFailed $event)
    {
        $message = $event->message;
        $error = $event->exception?->getMessage() ?? 'Unknown error';

        MailLog::create([
            'to_email' => $this->formatAddress($message->getTo()),
            'from_email' => $this->formatAddress($message->getFrom()),
            'subject' => $message->getSubject(),
            'body' => $this->extractBody($message),
            'status' => 'failed',
            'error_message' => $error,
            'sent_at' => now(),
        ]);
    }

    private function formatAddress($addresses)
    {
        if (empty($addresses)) return null;
        return collect($addresses)->map(fn($a) => $a->getAddress())->implode(', ');
    }

    private function extractBody($message)
    {
        try {
            if (method_exists($message, 'getHtmlBody')) return $message->getHtmlBody() ?: '';
            if (method_exists($message, 'getBody')) {
                $body = $message->getBody();
                if (is_string($body)) return $body;
                if (is_object($body) && method_exists($body, 'toString')) return $body->toString();
            }
            return (string) $message;
        } catch (\Throwable $e) {
            return '';
        }
    }
}
