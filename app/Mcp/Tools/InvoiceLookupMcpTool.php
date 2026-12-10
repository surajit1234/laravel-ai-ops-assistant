<?php

namespace App\Mcp\Tools;

use App\Models\Invoice;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class InvoiceLookupMcpTool extends Tool
{
    /**
     * The tool's description shown to Claude / VS Code Copilot.
     */
    protected string $description = 'Look up live customer invoice details, payment status, and amount from PostgreSQL by invoice number.';

    /**
     * Define the validated input schema for external MCP clients.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'invoice_number' => $schema->string()
                ->description('The invoice reference number, e.g. INV-2026-99')
                ->required(),
        ];
    }

    /**
     * Execute the tool when called by an MCP client.
     */
    public function handle(Request $request): Response
    {
        $number = strtoupper(trim($request->get('invoice_number')));
        $invoice = Invoice::where('invoice_number', $number)->first();

        if (! $invoice) {
            return Response::text("No invoice found in PostgreSQL matching {$number}.");
        }

        return Response::text(json_encode([
            'invoice_number' => $invoice->invoice_number,
            'customer_name'  => $invoice->customer_name,
            'amount'         => (float) $invoice->amount,
            'status'         => $invoice->status,
            'updated_at'     => $invoice->updated_at?->toDateTimeString(),
        ], JSON_PRETTY_PRINT));
    }
}
