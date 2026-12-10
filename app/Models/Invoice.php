<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    //
    /**
     * Mass-assignable billing attributes populated by FetchInvoiceEmails
     * and seeded for SupportTriageAgent / BillingOpsServer.
     */
    protected $fillable = [
        'invoice_number',
        'customer_name',
        'amount',
        'status',   // paid, unpaid, overdue
        'due_date',
    ];

    /**
     * Attribute type casting for clean JSON serialization in Prism & MCP tools.
     */
    protected function casts(): array
    {
        return [
            'amount'   => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    /**
     * Reusable scope used by CheckInvoiceStatusTool and InvoiceLookupMcpTool
     * to normalize case and whitespace when an LLM passes an invoice number.
     */
    public function scopeByNumber(Builder $query, string $invoiceNumber): Builder
    {
        return $query->where('invoice_number', strtoupper(trim($invoiceNumber)));
    }
}
