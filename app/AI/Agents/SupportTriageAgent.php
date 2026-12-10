<?php

namespace App\AI\Agents;

use App\AI\Tools\CheckInvoiceStatusTool;
use App\AI\Tools\SearchPolicyTool;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;

class SupportTriageAgent
{
    public function handle(string $userMessage): string
    {
        $response = Prism::text()
            ->using(Provider::Ollama, 'llama3.2')
            ->withClientOptions(['timeout' => 300])
            ->withSystemPrompt(
                'You are an internal billing operations assistant. ' .
                'You have two tools: check_invoice_status (for live invoice amounts, customers, and payment status) ' .
                'and search_company_policy (for company refund windows, late fees, and SLA rules). ' .
                'Call whichever tool(s) are needed to answer accurately. Never guess invoice numbers or policy rules.'
            )
            ->withTools([
                new CheckInvoiceStatusTool(),
                new SearchPolicyTool()
            ])
            ->withMaxSteps(5)
            ->withPrompt($userMessage)
            ->asText();

        return $response->text;
    }
}