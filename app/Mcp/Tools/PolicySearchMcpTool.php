<?php

namespace App\Mcp\Tools;

use App\AI\Services\EmbeddingService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class PolicySearchMcpTool extends Tool
{
    protected string $description = 'Search company billing, refund, late fee, and SLA policies stored in pgvector.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('The policy question or rule to look up, e.g. refund window for invoices over 1000')
                ->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $answer = app(EmbeddingService::class)->answerQuestion($request->get('query'));

        return Response::text($answer);
    }
}

