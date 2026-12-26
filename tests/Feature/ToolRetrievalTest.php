<?php

namespace Tests\Feature;

use App\Mcp\Servers\PolymarketServer;
use App\Mcp\Tools\SearchMarketsTool;
use App\Models\McpToolEmbedding;
use App\Services\McpToolIndexer;
use App\Services\ToolRetriever;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\EmbeddingsResponse;
use Tests\TestCase;

class ToolRetrievalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ai.mcp_tool_retrieval.k', 4);
        config()->set('ai.mcp_tool_retrieval.embedding_dimensions', 8);
        config()->set('ai.mcp_tool_retrieval.embedding_model', 'text-embedding-3-small');
        config()->set('ai.mcp_tool_retrieval.core_tools', [
            SearchMarketsTool::class,
        ]);
    }

    public function test_indexer_embeds_every_registered_tool(): void
    {
        Embeddings::fake(fn () => $this->fakeEmbeddingsFor(count(PolymarketServer::toolClasses())));

        $report = app(McpToolIndexer::class)->index();

        $this->assertCount(count(PolymarketServer::toolClasses()), $report);
        $this->assertSame(
            count(PolymarketServer::toolClasses()),
            McpToolEmbedding::count(),
        );
    }

    public function test_indexer_skips_tools_when_hash_unchanged(): void
    {
        Embeddings::fake(fn () => $this->fakeEmbeddingsFor(count(PolymarketServer::toolClasses())));

        app(McpToolIndexer::class)->index();

        Embeddings::fake(fn () => $this->fakeEmbeddingsFor(count(PolymarketServer::toolClasses())));
        $report = app(McpToolIndexer::class)->index();

        foreach ($report as $entry) {
            $this->assertSame('skipped', $entry['status']);
        }
    }

    public function test_retriever_returns_top_k_plus_core_tools(): void
    {
        Embeddings::fake(fn () => $this->fakeEmbeddingsFor(count(PolymarketServer::toolClasses())));
        app(McpToolIndexer::class)->index();

        Embeddings::fake(fn () => $this->fakeEmbeddingsFor(1));

        $result = app(ToolRetriever::class)->retrieve('whatever the query is');

        $this->assertNotEmpty($result['tool_classes']);
        $this->assertContains(SearchMarketsTool::class, $result['tool_classes']);
        $this->assertLessThanOrEqual(
            (int) config('ai.mcp_tool_retrieval.k') + 1,
            count($result['tool_classes']),
        );
        $this->assertTrue($result['embedded_query']);
        $this->assertSame(7, $result['embedding_tokens']);
    }

    public function test_retriever_falls_back_when_index_empty(): void
    {
        $result = app(ToolRetriever::class)->retrieve('anything');

        $this->assertSame([SearchMarketsTool::class], $result['tool_classes']);
        $this->assertFalse($result['embedded_query']);
    }

    private function fakeEmbeddingsFor(int $count): EmbeddingsResponse
    {
        $vectors = array_map(
            fn () => Embeddings::fakeEmbedding(8),
            range(1, $count)
        );

        return new EmbeddingsResponse($vectors, new Usage(7), new Meta(provider: 'fake', model: 'fake-model'));
    }
}
