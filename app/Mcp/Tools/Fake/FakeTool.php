<?php

namespace App\Mcp\Tools\Fake;

use App\Mcp\Tools\LoggingTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

/**
 * Base class for fake/stub MCP tools.
 *
 * These tools exist to inflate the catalog so the vector retrieval (mode A)
 * has a meaningful signal to compare against the all-tools mode (mode B).
 * They never call real APIs — they return a small canned JSON.
 */
abstract class FakeTool extends LoggingTool
{
    /** @return array<string, mixed> */
    abstract protected function fakePayload(Request $request): array;

    /** @return array<string, mixed> */
    abstract protected function paramSchema(JsonSchema $schema): array;

    protected function doHandle(Request $request): Response
    {
        $payload = $this->fakePayload($request);
        $payload['_note'] = 'fake tool — this response is canned';

        return Response::text(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->paramSchema($schema);
    }
}
