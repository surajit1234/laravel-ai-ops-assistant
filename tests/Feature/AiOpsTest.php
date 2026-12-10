<?php

namespace Tests\Feature;

use App\Mcp\Servers\BillingOpsServer;
use App\Mcp\Tools\InvoiceLookupMcpTool;
use App\Mcp\Tools\PolicySearchMcpTool;
use App\Models\DocumentChunk;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\EmbeddingsResponseFake;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\ValueObjects\Embedding;
use Prism\Prism\ValueObjects\ToolCall;
use Tests\TestCase;

class AiOpsTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_chat_endpoint_executes_invoice_lookup_tool_via_prism_fake(): void
    {
        Invoice::create([
            'invoice_number' => 'INV-2026-99',
            'customer_name'  => 'Acme Corp',
            'amount'         => 1500.00,
            'status'         => 'paid',
        ]);

        Prism::fake([
            TextResponseFake::make()
                ->withText('')
                ->withToolCalls([
                    new ToolCall(
                        id: 'call_1',
                        name: 'check_invoice_status',
                        arguments: ['invoice_number' => 'INV-2026-99']
                    ),
                ])
                ->withFinishReason(FinishReason::ToolCalls),

            TextResponseFake::make()
                ->withText('Invoice INV-2026-99 for Acme Corp ($1,500.00) is currently paid.')
                ->withFinishReason(FinishReason::Stop),
        ]);

        // Replace '/ops-chat' and 'question' with your exact web route URI & form input name
        $response = $this->post('/assistant/ask', [
            'mode'     => 'agent',
            'question' => 'What is the status of invoice INV-2026-99?',
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('answer', 'Invoice INV-2026-99 for Acme Corp ($1,500.00) is currently paid.');
        
    }

    public function test_mcp_server_invoice_lookup_tool_returns_live_invoice_json(): void
    {
        Invoice::create([
            'invoice_number' => 'INV-2026-99',
            'customer_name'  => 'Acme Corp',
            'amount'         => 1500.00,
            'status'         => 'paid',
        ]);

        $response = BillingOpsServer::tool(InvoiceLookupMcpTool::class, [
            'invoice_number' => 'INV-2026-99',
        ]);

        $response
            ->assertOk()
            ->assertSee('INV-2026-99')
            ->assertSee('Acme Corp')
            ->assertSee('paid');
    }

    public function test_mcp_server_policy_search_tool_returns_matching_policy_via_pgvector(): void
    {
        $fakeVector = array_fill(0, 768, 0.01);

        DocumentChunk::create([
            'title'     => 'Refund Policy',
            'content'   => 'Invoices over $1,000 qualify for a full refund within 14 days of payment.',
            'embedding' => $fakeVector,
        ]);

        Prism::fake([
            // 1. Fake response for Prism::embeddings() inside EmbeddingService
            EmbeddingsResponseFake::make()
                ->withEmbeddings([
                    Embedding::fromArray($fakeVector),
                ]),

            // 2. Fake response for Prism::text() inside EmbeddingService::answerQuestion()
            TextResponseFake::make()
                ->withText('Under our Refund Policy, invoices over $1,000 qualify for a full refund within 14 days.'),
        ]);

        $response = BillingOpsServer::tool(PolicySearchMcpTool::class, [
            'query' => 'What is the refund window for invoices over 1000?',
        ]);

        $response
            ->assertOk()
            ->assertSee('Refund Policy')
            ->assertSee('14 days');
    }

}
