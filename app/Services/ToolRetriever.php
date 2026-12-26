<?php

namespace App\Services;

use App\Mcp\Servers\PolymarketServer;
use App\Models\McpToolEmbedding;
use Laravel\Ai\Embeddings;

class ToolRetriever
{
    /**
     * Retrieve top-K tool classes most relevant to the given query.
     *
     * Always prepends the configured "core" tools so high-level entry points
     * (e.g. search) are never missing.
     *
     * @return array{tool_classes: array<int, string>, scored: array<int, array{tool_class: string, score: float}>, embedded_query: bool}
     */
    public function retrieve(string $query, ?int $k = null): array
    {
        $k = $k ?? (int) config('ai.mcp_tool_retrieval.k', 4);
        $core = (array) config('ai.mcp_tool_retrieval.core_tools', []);
        $allKnown = PolymarketServer::toolClasses();

        $rows = McpToolEmbedding::query()->get();

        if ($rows->isEmpty() || trim($query) === '') {
            return [
                'tool_classes' => $this->fallback($core, $allKnown),
                'scored' => [],
                'embedded_query' => false,
                'embedding_tokens' => 0,
            ];
        }

        $model = (string) config('ai.mcp_tool_retrieval.embedding_model');
        $dimensions = (int) config('ai.mcp_tool_retrieval.embedding_dimensions');
        $provider = (string) config('ai.default_for_embeddings', 'openai');

        $response = Embeddings::for([$query])
            ->dimensions($dimensions)
            ->generate(provider: $provider, model: $model);

        $queryVector = $response->first();

        $scored = $rows->map(function (McpToolEmbedding $row) use ($queryVector) {
            return [
                'tool_class' => $row->tool_class,
                'score' => $this->cosine($queryVector, (array) $row->embedding),
            ];
        })->sortByDesc('score')->values()->all();

        $selected = collect($scored)
            ->take($k)
            ->pluck('tool_class')
            ->all();

        $merged = collect($core)
            ->concat($selected)
            ->unique()
            ->filter(fn ($cls) => in_array($cls, $allKnown, true))
            ->values()
            ->all();

        return [
            'tool_classes' => $merged,
            'scored' => $scored,
            'embedded_query' => true,
            'embedding_tokens' => $response->usage->inputTokens,
        ];
    }

    /**
     * @param  array<int, string>  $core
     * @param  array<int, string>  $allKnown
     * @return array<int, string>
     */
    private function fallback(array $core, array $allKnown): array
    {
        $valid = array_values(array_filter($core, fn ($cls) => in_array($cls, $allKnown, true)));

        return $valid !== [] ? $valid : $allKnown;
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    private function cosine(array $a, array $b): float
    {
        $len = min(count($a), count($b));

        if ($len === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $magA = 0.0;
        $magB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $av = (float) $a[$i];
            $bv = (float) $b[$i];
            $dot += $av * $bv;
            $magA += $av * $av;
            $magB += $bv * $bv;
        }

        if ($magA === 0.0 || $magB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($magA) * sqrt($magB));
    }
}
