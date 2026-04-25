<?php

namespace App\Http\Controllers;

use App\Ai\Agents\PolymarketChatAgent;
use App\Ai\Agents\SuggestionsAgent;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Ai\Streaming\Events\ReasoningDelta;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chatService) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'string', 'uuid'],
            'mode' => ['nullable', 'in:vector,all'],
        ]);

        $result = $this->chatService->chat(
            message: $validated['message'],
            conversationId: $validated['conversation_id'] ?? null,
            mode: $validated['mode'] ?? ChatService::MODE_VECTOR,
        );

        return response()->json($result);
    }

    public function stream(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'string', 'uuid'],
            'mode' => ['nullable', 'in:vector,all'],
        ]);

        $message = $validated['message'];
        $conversationId = $validated['conversation_id'] ?? (string) Str::uuid();
        $mode = $validated['mode'] ?? ChatService::MODE_VECTOR;
        $history = ChatService::loadHistory($conversationId);
        $selection = $this->chatService->selectTools($mode, $message);

        return response()->stream(function () use ($message, $conversationId, $history, $mode, $selection) {
            set_time_limit(0);

            $emit = static function (string $type, array $data): void {
                echo "event: {$type}\n";
                echo 'data: '.json_encode($data)."\n\n";
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();
            };

            $emit('start', [
                'conversation_id' => $conversationId,
                'mode' => $mode,
                'tools' => array_map('class_basename', $selection['tool_classes']),
            ]);

            $agent = new PolymarketChatAgent($history, $selection['tool_classes']);
            $fullText = '';
            $inThinkTag = false;
            $thinkBuffer = '';
            $toolSteps = [];
            $currentCalls = [];
            $currentResults = [];
            $hasSeenResults = false;

            $start = microtime(true);
            $streamResponse = $agent->stream($message);

            foreach ($streamResponse as $chunk) {
                if ($chunk instanceof ReasoningDelta) {
                    continue;
                }

                if ($chunk instanceof TextDelta) {
                    $thinkBuffer .= $chunk->delta;

                    while ($thinkBuffer !== '') {
                        if ($inThinkTag) {
                            $end = strpos($thinkBuffer, '</think>');
                            if ($end === false) {
                                $thinkBuffer = '';
                                break;
                            }
                            $thinkBuffer = substr($thinkBuffer, $end + strlen('</think>'));
                            $inThinkTag = false;
                        } else {
                            $startTag = strpos($thinkBuffer, '<think>');
                            if ($startTag === false) {
                                $fullText .= $thinkBuffer;
                                $emit('text', ['chunk' => $thinkBuffer]);
                                $thinkBuffer = '';
                                break;
                            }
                            if ($startTag > 0) {
                                $before = substr($thinkBuffer, 0, $startTag);
                                $fullText .= $before;
                                $emit('text', ['chunk' => $before]);
                            }
                            $thinkBuffer = substr($thinkBuffer, $startTag + strlen('<think>'));
                            $inThinkTag = true;
                        }
                    }

                    continue;
                }

                if ($chunk instanceof ToolCall) {
                    if ($hasSeenResults) {
                        $toolSteps[] = ['calls' => array_values($currentCalls), 'results' => array_values($currentResults)];
                        $currentCalls = [];
                        $currentResults = [];
                        $hasSeenResults = false;
                    }

                    $currentCalls[$chunk->toolCall->id] = $chunk->toolCall;

                    $emit('tool_start', [
                        'id' => $chunk->toolCall->id,
                        'name' => $chunk->toolCall->name,
                        'args' => $chunk->toolCall->arguments ?? [],
                    ]);
                } elseif ($chunk instanceof ToolResult) {
                    $hasSeenResults = true;
                    $currentResults[$chunk->toolResult->id] = $chunk->toolResult;

                    $emit('tool_end', [
                        'id' => $chunk->toolResult->id,
                        'name' => $chunk->toolResult->name,
                        'error' => ! $chunk->successful,
                        'result' => $chunk->toolResult->result,
                    ]);
                }
            }

            if (! empty($currentCalls)) {
                $toolSteps[] = ['calls' => array_values($currentCalls), 'results' => array_values($currentResults)];
            }

            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $usage = $streamResponse->usage;
            $usagePayload = $usage ? [
                'prompt_tokens' => $usage->promptTokens,
                'completion_tokens' => $usage->completionTokens,
                'cache_read_input_tokens' => $usage->cacheReadInputTokens,
                'cache_write_input_tokens' => $usage->cacheWriteInputTokens,
                'reasoning_tokens' => $usage->reasoningTokens,
                'embedding_tokens' => $selection['embedding_tokens'] ?? null,
            ] : null;

            $emit('usage', ['usage' => $usagePayload]);
            $emit('done', ['latency_ms' => $latencyMs]);

            ChatService::saveHistory($conversationId, $history, $message, $fullText, $toolSteps);
            ChatService::recordMetric($conversationId, $mode, $message, $selection, $latencyMs, $usage);

            try {
                $context = "User asked: \"{$message}\"\n\nAssistant replied: \"".mb_substr($fullText, 0, 800).'"';
                $result = (new SuggestionsAgent)->prompt($context);
                $raw = trim($result->text);
                $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw);
                $raw = preg_replace('/\s*```$/', '', $raw);
                $questions = json_decode($raw, true);
                if (is_array($questions) && count($questions) >= 2) {
                    $emit('suggestions', ['questions' => [trim($questions[0]), trim($questions[1])]]);
                }
            } catch (\Throwable) {
                // suggestions optional
            }

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }
}
