<?php

namespace App\Ai\Tools\Fake;

use App\Ai\McpToolAdapter;
use Laravel\Mcp\Server\Tool as McpTool;

class GetSportsScoreTool extends McpToolAdapter
{
    protected function mcpTool(): McpTool
    {
        return new \App\Mcp\Tools\Fake\GetSportsScoreTool;
    }
}
