<?php

namespace App\Mcp\Tools;

use Illuminate\Support\Facades\Log;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Base class for all Polymarket MCP tools.
 *
 * Wraps doHandle() with:
 *  - structured log on call start (tool name + params)
 *  - elapsed time on success
 *  - error log + safe response on uncaught exceptions
 */
abstract class LoggingTool extends Tool
{
    final public function handle(Request $request): Response|\Generator
    {
        $tool = class_basename(static::class);
        $params = $this->safeParams($request);

        Log::info("[MCP] {$tool} called", $params);

        $start = microtime(true);

        try {
            $result = $this->doHandle($request);

            if ($result instanceof \Generator) {
                return $this->wrapGenerator($result, $tool, $start);
            }

            $ms = (int) round((microtime(true) - $start) * 1000);
            Log::info("[MCP] {$tool} OK ({$ms}ms)");

            return $result;
        } catch (\Throwable $e) {
            $ms = (int) round((microtime(true) - $start) * 1000);
            Log::error("[MCP] {$tool} EXCEPTION ({$ms}ms): {$e->getMessage()}", [
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Response::text("Internal tool error: {$e->getMessage()}");
        }
    }

    private function wrapGenerator(\Generator $generator, string $tool, float $start): \Generator
    {
        try {
            yield from $generator;
            $ms = (int) round((microtime(true) - $start) * 1000);
            Log::info("[MCP] {$tool} OK ({$ms}ms)");
        } catch (\Throwable $e) {
            $ms = (int) round((microtime(true) - $start) * 1000);
            Log::error("[MCP] {$tool} EXCEPTION ({$ms}ms): {$e->getMessage()}", [
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            yield Response::text("Internal tool error: {$e->getMessage()}");
        }
    }

    abstract protected function doHandle(Request $request): Response|\Generator;

    private function safeParams(Request $request): array
    {
        $raw = [];
        foreach (['keyword', 'limit', 'min_volume', 'category', 'token_id', 'market_slug', 'depth', 'min_edge', 'min_liquidity', 'min_score', 'top', 'amount', 'from', 'to', 'symbol', 'source'] as $key) {
            $val = $request->get($key);
            if ($val !== null && $val !== '') {
                $raw[$key] = is_string($val) && strlen($val) > 60
                    ? substr($val, 0, 60).'…'
                    : $val;
            }
        }

        return $raw;
    }
}
