<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use App\AI\Services\InvoiceExtractorService;
use App\Models\Invoice;
use DirectoryTree\ImapEngine\Mailbox;
use Illuminate\Support\Str;


#[Signature('app:fetch-invoice-emails')]
#[Description('Command description')]
class FetchInvoiceEmails extends Command
{
    /**
     * Execute the console command.
     */
    protected $signature = 'app:fetch-invoice-emails';
    protected $description = 'Read recent unread billing emails, extract invoice JSON via AI, and upsert into PostgreSQL';

    public function handle(InvoiceExtractorService $extractor): int
    {
        $mailbox = new Mailbox([
            'host'       => env('IMAP_HOST', '://gmail.com'),
            'port'       => (int) env('IMAP_PORT', 993),
            'encryption' => env('IMAP_ENCRYPTION', 'ssl'),
            'username'   => env('IMAP_USERNAME'),
            'password'   => env('IMAP_PASSWORD'),
        ]);

        try {
            $messages = $mailbox->inbox()
                ->messages()
                ->unseen()
                ->since(now()->subDays(2)) // Ignore old unread inbox backlog
                ->withHeaders()
                ->withBody()
                ->limit(5)
                ->get();
        } catch (\InvalidArgumentException $e) {
            $this->info('No recent unread emails found.');
            return self::SUCCESS;
        }

        foreach ($messages as $message) {
            $subject = $message->subject() ?? '(No Subject)';
            $rawBody = $message->text() ?? strip_tags((string) $message->html());
            $cleanBody = Str::limit(preg_replace('/\s+/', ' ', trim($rawBody)), 1500);

            // Fast pre-filter: skip obvious non-billing emails without wasting LLM time
            if (! Str::contains(strtolower($subject . ' ' . $cleanBody), ['invoice', 'inv-', 'payment', 'receipt', 'billing'])) {
                $this->warn("Skipped non-billing email (pre-filter): {$subject}");
                continue; // Leave non-billing personal emails unread in your Gmail!
            }

            $this->line("Extracting invoice from: {$subject}");

            $extracted = $extractor->extractFromEmail("Subject: {$subject}\n\n{$cleanBody}");

            if (empty($extracted['invoice_number']) || $extracted['intent'] === 'other') {
                $this->warn("Skipped (no valid invoice number found): {$subject}");
                continue;
            }

            $invoice = Invoice::updateOrCreate(
                ['invoice_number' => strtoupper(trim($extracted['invoice_number']))],
                [
                    'customer_name' => $extracted['customer_name'] ?: 'Unknown Customer',
                    'amount'        => (float) $extracted['amount'],
                    'status'        => $extracted['intent'] === 'payment_confirmation' ? 'paid' : 'unpaid',
                ]
            );

            $this->info("Saved Invoice {$invoice->invoice_number} ({$invoice->status}) - \${$invoice->amount}");
            $message->markSeen(); // Only mark processed invoice emails as read
        }

        return self::SUCCESS;
    }
}
