<?php

namespace App\Console\Commands;

use App\Models\MailLog;
use Illuminate\Console\Command;

class ProcessEmailBounces extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mail:process-bounces 
                            {--email= : Mark specific email as bounced}
                            {--reason= : Bounce reason}
                            {--file= : Process bounces from file (one email per line)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process email bounces and mark them as failed';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('email')) {
            return $this->processSingleEmail();
        }

        if ($this->option('file')) {
            return $this->processFromFile();
        }

        $this->error('Please specify either --email or --file option');
        return 1;
    }

    private function processSingleEmail()
    {
        $email = $this->option('email');
        $reason = $this->option('reason') ?? 'Manually marked as bounced via command';

        $mailLogs = MailLog::where('to_email', $email)
                          ->where('status', 'sent')
                          ->get();

        if ($mailLogs->isEmpty()) {
            $this->error("No sent emails found for: {$email}");
            return 1;
        }

        foreach ($mailLogs as $log) {
            $log->markAsBounced($reason);
            $this->info("Marked email ID {$log->id} to {$email} as bounced");
        }

        $this->info("Processed {$mailLogs->count()} emails for {$email}");
        return 0;
    }

    private function processFromFile()
    {
        $file = $this->option('file');
        $reason = $this->option('reason') ?? 'Bulk bounce processing from file';

        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return 1;
        }

        $emails = array_filter(array_map('trim', file($file)));
        $processedCount = 0;
        $skippedCount = 0;

        $this->info("Processing " . count($emails) . " email addresses...");

        $progressBar = $this->output->createProgressBar(count($emails));
        $progressBar->start();

        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skippedCount++;
                $progressBar->advance();
                continue;
            }

            $mailLogs = MailLog::where('to_email', $email)
                              ->where('status', 'sent')
                              ->get();

            foreach ($mailLogs as $log) {
                $log->markAsBounced($reason);
                $processedCount++;
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();

        $this->info("Bulk processing completed:");
        $this->info("- Processed: {$processedCount} emails");
        $this->info("- Skipped invalid: {$skippedCount} addresses");

        return 0;
    }
}
