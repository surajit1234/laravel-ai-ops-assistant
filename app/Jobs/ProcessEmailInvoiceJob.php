<?php

namespace App\Jobs;

use App\AI\Services\InvoiceExtractorService;
use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class ProcessEmailInvoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 150;

    public function __construct(
        public string $subject,
        public string $body
    ) {}

    public function handle(InvoiceExtractorService $extractor): void
    {
        $cleanBody = Str::limit(preg_replace('/\s+/', ' ', trim($this->body)), 1500);
        $extracted = $extractor->extractFromEmail("Subject: {$this->subject}\n\n{$cleanBody}");
        
        $status = strtolower(trim($extracted['status'] ?? 'unpaid'));
        if (! in_array($status, ['paid', 'unpaid', 'overdue'], true)) {
            $status = 'unpaid';
        }

        Invoice::updateOrCreate(
            ['invoice_number' => strtoupper(trim($extracted['invoice_number']))],
            [
                'customer_name' => $extracted['customer_name'] ?: 'Unknown Customer',
                'amount'        => (float) $extracted['amount'],
                'status'        => strtolower($extracted['status'] ?? 'unpaid'),
            ]
        );
    }
}

