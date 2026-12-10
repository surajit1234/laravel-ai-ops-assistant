<?php

use App\Mcp\Servers\BillingOpsServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::local('billing-ops', BillingOpsServer::class);