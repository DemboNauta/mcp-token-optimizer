<?php

namespace App\Services;

use App\Ai\Agents\PolymarketChatAgent;
use App\Mcp\Servers\PolymarketServer;
use App\Models\ChatMetric;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool as McpTool;

class ChatService
{
    public const MODE_VECTOR = 'vector';

    public const MODE_ALL = 'all';

    private const MAX_HISTORY_MESSAGES = 100;

    private const CACHE_TTL_SECONDS = 60 * 60 * 24; // 24h

    public function __construct(private readonly ToolRetriever $retriever) {}

    /**
     * @return array{message: string, conversation_id: string, mode: string, tools: array<int, string>}
     */
    public function chat(string $message, ?string $conversationId = null, string $mode = self::MODE_VECTOR): array
    {
        $conversationId = $conversationId ?? (string) Str::uuid();
        $history = self::loadHistory($conversationId);

        $selection = $this->selectTools($mode, $message);

        $start = microtime(true);
        $response = (new PolymarketChatAgent($history, $selection['tool_classes']))
            ->prompt($message);
        $latencyMs = (int) round((microtime(true) - $start) * 1000);

        self::saveHistory($conversationId, $history, $message, $response->text);

        self::recordMetric($conversationId, $mode, $message, $selection, $latencyMs, $response->usage ?? null);

        return [
            'message' => $response->text,
            'conversation_id' => $conversationId,
            'mode' => $mode,
            'tools' => $selection['tool_classes'],
        ];
    }

    /**
     * Select the tool classes the agent should expose for this turn.
     *
     * @return array{tool_classes: array<int, string>, scored: array<int, array{tool_class: string, score: float}>, embedded_query: bool}
     */
    public function selectTools(string $mode, string $message): array
    {
        if ($mode === self::MODE_ALL) {
            return [
                'tool_classes' => PolymarketServer::toolClasses(),
                'scored' => [],
                'embedded_query' => false,
            ];
        }

        return $this->retriever->retrieve($message);
    }

    public static function loadHistory(string $conversationId): array
    {
        return Cache::get("chat_history:{$conversationId}", []);
    }

    public static function saveHistory(
        string $conversationId,
        array $history,
        string $userMessage,
        string $assistantMessage,
        array $toolSteps = [],
    ): void {
        $history[] = ['role' => 'user', 'content' => $userMessage];

        foreach ($toolSteps as $step) {
            $history[] = [
                'role' => 'assistant',
                'content' => '',
                'tool_calls' => array_map(fn ($tc) => $tc->toArray(), $step['calls']),
            ];
            $history[] = [
                'role' => 'tool_result',
                'content' => null,
                'tool_results' => array_map(fn ($tr) => $tr->toArray(), $step['results']),
            ];
        }

        $history[] = ['role' => 'assistant', 'content' => $assistantMessage];

        if (count($history) > self::MAX_HISTORY_MESSAGES) {
            $history = array_slice($history, -self::MAX_HISTORY_MESSAGES);
        }

        Cache::put("chat_history:{$conversationId}", $history, self::CACHE_TTL_SECONDS);
    }

    public static function newConversationId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Estimate prompt-side cost of the tool catalog by serializing every selected
     * tool's MCP definition (name, description, inputSchema) and counting bytes.
     *
     * @param  array<int, string>  $toolClasses
     * @return array{chars: int, token_estimate: int}
     */
    public static function estimateToolSchemaSize(array $toolClasses): array
    {
        $chars = 0;

        foreach ($toolClasses as $cls) {
            try {
                /** @var McpTool $tool */
                $tool = app($cls);
                $chars += strlen(json_encode($tool->toArray(), JSON_UNESCAPED_SLASHES) ?: '');
            } catch (\Throwable) {
                // ignore unresolvable
            }
        }

        return [
            'chars' => $chars,
            'token_estimate' => (int) ceil($chars / 4),
        ];
    }

    /**
     * @param  array{tool_classes: array<int, string>, scored: array<int, array{tool_class: string, score: float}>, embedded_query: bool}  $selection
     */
    public static function recordMetric(
        string $conversationId,
        string $mode,
        string $message,
        array $selection,
        int $latencyMs,
        mixed $usageOrResponse = null,
    ): void {
        $size = self::estimateToolSchemaSize($selection['tool_classes']);

        $usage = $usageOrResponse;
        if (is_object($usage) && isset($usage->usage)) {
            $usage = $usage->usage;
        }

        $promptTokens = is_object($usage) ? ($usage->promptTokens ?? null) : null;
        $completionTokens = is_object($usage) ? ($usage->completionTokens ?? null) : null;
        $cacheReadTokens = is_object($usage) ? ($usage->cacheReadInputTokens ?? null) : null;
        $cacheWriteTokens = is_object($usage) ? ($usage->cacheWriteInputTokens ?? null) : null;
        $reasoningTokens = is_object($usage) ? ($usage->reasoningTokens ?? null) : null;

        ChatMetric::create([
            'conversation_id' => $conversationId,
            'mode' => $mode,
            'tools_count' => count($selection['tool_classes']),
            'tools_schema_chars' => $size['chars'],
            'tools_schema_token_estimate' => $size['token_estimate'],
            'latency_ms' => $latencyMs,
            'prompt_tokens' => is_int($promptTokens) ? $promptTokens : null,
            'completion_tokens' => is_int($completionTokens) ? $completionTokens : null,
            'cache_read_input_tokens' => is_int($cacheReadTokens) ? $cacheReadTokens : null,
            'cache_write_input_tokens' => is_int($cacheWriteTokens) ? $cacheWriteTokens : null,
            'reasoning_tokens' => is_int($reasoningTokens) ? $reasoningTokens : null,
            'embedding_tokens' => $selection['embedding_tokens'] ?? null,
            'selected_tools' => array_map('class_basename', $selection['tool_classes']),
            'scored_tools' => array_map(static fn (array $s) => [
                'tool' => class_basename($s['tool_class']),
                'score' => round($s['score'], 4),
            ], $selection['scored']),
            'message_excerpt' => mb_substr($message, 0, 500),
        ]);
    }
}
