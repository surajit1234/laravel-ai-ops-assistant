<?php

namespace App\Mcp\Servers;

use Laravel\Mcp\Server;
use App\Mcp\Tools\InvoiceLookupMcpTool;
use App\Mcp\Tools\PolicySearchMcpTool;

#[Name('Billing Ops Server')]
#[Version('0.0.1')]
#[Instructions('Provides read-only access to live PostgreSQL billing and invoice records.')]
class BillingOpsServer extends Server
{
    protected array $tools = [
        //
        InvoiceLookupMcpTool::class,
        PolicySearchMcpTool::class,
    ];
}
