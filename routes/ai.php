<?php

use App\Mcp\Servers\PolymarketServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', PolymarketServer::class);
