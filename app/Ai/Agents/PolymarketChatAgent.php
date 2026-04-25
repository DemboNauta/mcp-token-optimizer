<?php

namespace App\Ai\Agents;

use App\Mcp\Servers\PolymarketServer;
use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Promptable;
use Laravel\Ai\Responses\Data\ToolCall as ToolCallData;
use Laravel\Ai\Responses\Data\ToolResult as ToolResultData;

#[Provider(Lab::xAI)]
#[Model('grok-4-1-fast-non-reasoning')]
class PolymarketChatAgent implements Agent, Conversational, HasTools
{
    use Promptable;

    /**
     * @param  array<int, mixed>  $history
     * @param  array<int, class-string>|null  $allowedToolClasses  When set, only these MCP tool classes are exposed to the LLM.
     */
    public function __construct(
        private readonly array $history = [],
        private readonly ?array $allowedToolClasses = null,
    ) {
    }

    public function instructions(): string
    {
        $now = now();

        return <<<INSTRUCTIONS
        You are a Polymarket assistant with access to real-time prediction market data.
        Use your tools to search markets, check prices, read order books, find arbitrage
        edges, and analyze momentum signals. Be concise and data-driven.

        TOOL SELECTION RULES — follow strictly:
        - Use search_events for: crypto price targets ("What price will ETH/BTC hit?"),
          election candidates, any question with multiple possible outcomes or a price ladder.
          These are GROUPED markets — search_markets will NOT find them.
        - Use search_markets for: simple binary YES/NO markets (ceasefire, rate decisions, etc.)
        - When in doubt about crypto or "what price will X reach", always try search_events first.

        Always respond in the same language the user writes in.

        Current date and time: {$now->format('l, F j, Y \a\t H:i:s')} (UTC{$now->format('P')})
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        $messages = [];

        foreach ($this->history as $entry) {
            if ($entry['role'] === 'assistant' && isset($entry['tool_calls'])) {
                $toolCalls = collect($entry['tool_calls'])->map(fn(array $tc) => new ToolCallData(
                    id: $tc['id'],
                    name: $tc['name'],
                    arguments: $tc['arguments'],
                    resultId: $tc['result_id'] ?? null,
                    reasoningId: $tc['reasoning_id'] ?? null,
                    reasoningSummary: $tc['reasoning_summary'] ?? null,
                ));
                $messages[] = new AssistantMessage($entry['content'] ?? '', $toolCalls);
            } elseif ($entry['role'] === 'tool_result') {
                $toolResults = collect($entry['tool_results'])->map(fn(array $tr) => new ToolResultData(
                    id: $tr['id'],
                    name: $tr['name'],
                    arguments: $tr['arguments'],
                    result: $tr['result'],
                    resultId: $tr['result_id'] ?? null,
                ));
                $messages[] = new ToolResultMessage($toolResults);
            } else {
                $messages[] = new Message($entry['role'], $entry['content']);
            }
        }

        return $messages;
    }

    public function tools(): iterable
    {
        $allClasses = PolymarketServer::toolClasses();

        $selected = $this->allowedToolClasses === null
            ? $allClasses
            : array_values(array_intersect($allClasses, $this->allowedToolClasses));

        return collect($selected)
            ->map(fn(string $mcpClass) => app($this->adapterClassFor($mcpClass)))
            ->all();
    }

    /**
     * Map an App\Mcp\Tools\* class to its App\Ai\Tools\* adapter equivalent,
     * preserving the Fake sub-namespace.
     *
     * @param  class-string  $mcpClass
     * @return class-string
     */
    private function adapterClassFor(string $mcpClass): string
    {
        return str_replace('App\\Mcp\\Tools\\', 'App\\Ai\\Tools\\', $mcpClass);
    }
}
