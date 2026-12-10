<?php
namespace App\AI\Tools;

use App\Models\Invoice;
use Prism\Prism\Tool;

class CheckInvoiceStatusTool extends Tool
{
    public function __construct(){
        $this
            ->as('check_invoice_status')
            ->for('Look up the current payment status, amount, and due date for an invoice number.')
            ->withStringParameter('invoice_number', 'The exact invoice number, e.g. INV-2026-88')
            ->using($this);            
    }

    public function __invoke(string $invoice_number): string
    {
        $invoice = Invoice::where('invoice_number', $invoice_number)->first();

        if (!$invoice) {
            return "Invoice number {$invoice_number} not found.";
        }

        return json_encode([
            'invoice_number' => $invoice->invoice_number,
            'customer_name'  => $invoice->customer_name,
            'amount'         => $invoice->amount,
            'status'         => $invoice->status,
            'due_date'       => $invoice->due_date,
        ]);
    }
}