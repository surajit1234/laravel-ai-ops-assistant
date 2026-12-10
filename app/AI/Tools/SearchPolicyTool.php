<?php

namespace App\AI\Tools;

use App\AI\Services\EmbeddingService;
use Prism\Prism\Tool;

class SearchPolicyTool extends Tool
{
    public function __construct()
    {
        $this
            ->as('search_company_policy')
            ->for('Search company billing, refund, late fee, and SLA policies to check rules and eligibility.')
            ->withStringParameter('query', 'The specific policy topic or rule to look up, e.g. refund window for invoices over 1000')
            ->using($this);
    }

    public function __invoke(string $query): string
    {
        return app(EmbeddingService::class)->answerQuestion($query);
    }
}