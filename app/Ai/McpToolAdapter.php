<?php

namespace App\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Laravel\Mcp\Request as McpRequest;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool as McpTool;

/**
 * Bridges an App\Mcp\Tools\* class into a Laravel AI SDK tool.
 * Delegates description/schema to the MCP tool and converts
 * MCP Response → string for the AI layer.
 */
abstract class McpToolAdapter implements Tool
{
    abstract protected function mcpTool(): McpTool;

    public function description(): string
    {
        return $this->mcpTool()->description();
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->mcpTool()->schema($schema);
    }

    public function handle(Request $request): string
    {
        $mcpRequest = new McpRequest($request->all());
        $response = $this->mcpTool()->handle($mcpRequest);

        if ($response instanceof ResponseFactory) {
            return $response->responses()
                ->map(fn (Response $r): string => (string) $r->content())
                ->implode("\n");
        }

        if ($response instanceof \Generator) {
            $parts = [];
            foreach ($response as $r) {
                $parts[] = (string) $r->content();
            }

            return implode("\n", $parts);
        }

        return (string) $response->content();
    }
}
