<?php

namespace App\Ai\Tools;

use App\Ai\McpToolAdapter;
use Laravel\Mcp\Server\Tool as McpTool;

class SearchMarketsTool extends McpToolAdapter
{
    protected function mcpTool(): McpTool
    {
        return new \App\Mcp\Tools\SearchMarketsTool;
    }
}
