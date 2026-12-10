<?php
namespace App\AI\Services;

use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\StringSchema;

class InvoiceExtractorService
{
    public function extractFromEmail( string $emailBody ): array 
    {
        $schema = new objectSchema(
            name: 'InvoiceExtraction',
            description: 'Extracts invoice details from an email body.',
            properties:[
                new StringSchema(
                    name: 'invoice_number',
                    description: 'The invoice number extracted from the email.',
                ),
                new StringSchema(
                    name: 'customer_name',
                    description: 'The name of the customer associated with the invoice.',
                ),
                new NumberSchema(
                    name: 'amount',
                    description: 'The total amount of the invoice.',
                ),
                new StringSchema(
                    name: 'status',
                    description: 'Payment status of the invoice: "paid" if payment was received/completed, "overdue" if past due, otherwise "unpaid".',                    
                ),     
            ],
            requiredFields: ['invoice_number', 'customer_name', 'amount', 'intent']            
        );

        $response = Prism::structured()
            ->using(Provider::Ollama, 'llama3.2')    
            ->withClientOptions(['timeout' => 120]) // <-- Prevents 30s cURL timeout on local models        
            ->withSchema($schema)
            ->withSystemPrompt('Extract accurate billing entities from the customer email. Do not guess missing numbers.')
            ->withprompt($emailBody)
            ->asStructured();

        return $response->structured;
    }    
}