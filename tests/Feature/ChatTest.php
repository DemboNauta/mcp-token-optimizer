<?php

namespace Tests\Feature;

use App\Ai\Agents\PolymarketChatAgent;
use App\Ai\Agents\SuggestionsAgent;
use App\Mcp\Servers\PolymarketServer;
use App\Models\ChatMetric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_sends_the_full_catalog_and_records_token_usage(): void
    {
        config()->set('ai.providers.xai.key', 'test-key');

        Http::preventStrayRequests();
        Http::fake(['api.x.ai/*' => Http::response([
            'id' => 'resp_1',
            'model' => 'grok-4-1-fast-non-reasoning',
            'status' => 'completed',
            'output' => [[
                'type' => 'message',
                'role' => 'assistant',
                'status' => 'completed',
                'content' => [['type' => 'output_text', 'text' => 'Hola', 'annotations' => []]],
            ]],
            'usage' => [
                'input_tokens' => 1000,
                'output_tokens' => 50,
                'input_tokens_details' => ['cached_tokens' => 400],
            ],
        ])]);

        $this->postJson('/api/chat', ['message' => 'Hola', 'mode' => 'all'])
            ->assertOk()
            ->assertJsonPath('message', 'Hola');

        Http::assertSent(fn ($request) => count($request['tools']) === count(PolymarketServer::toolClasses()));

        $metric = ChatMetric::sole();
        $this->assertSame(1000, $metric->prompt_tokens);
        $this->assertSame(50, $metric->completion_tokens);
        $this->assertSame(400, $metric->cache_read_input_tokens);
    }

    public function test_stream_emits_every_event_and_records_a_metric(): void
    {
        PolymarketChatAgent::fake(['Hola mundo']);
        SuggestionsAgent::fake(['["¿A?", "¿B?"]']);

        $content = $this->post('/api/chat/stream', ['message' => 'Hola', 'mode' => 'all'])
            ->assertOk()
            ->streamedContent();

        foreach (['start', 'text', 'usage', 'done', 'suggestions'] as $event) {
            $this->assertStringContainsString("event: {$event}\n", $content);
        }

        $this->assertDatabaseCount('chat_metrics', 1);
    }

    public function test_chat_rejects_an_unknown_mode(): void
    {
        $this->postJson('/api/chat', ['message' => 'Hola', 'mode' => 'other'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mode');
    }
}
