<?php

namespace App\Http\Controllers;

use App\Models\ChatMetric;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MetricsController extends Controller
{
    public function index(Request $request): View
    {
        return view('metrics', $this->collectStats());
    }

    public function api(Request $request): JsonResponse
    {
        return response()->json($this->collectStats());
    }

    public function reset(Request $request): JsonResponse
    {
        $deleted = ChatMetric::query()->delete();

        return response()->json([
            'deleted' => $deleted,
        ]);
    }

    /**
     * @return array{aggregates: array<string, array<string, float|int|null>>, recent: Collection<int, ChatMetric>, total: int}
     */
    private function collectStats(): array
    {
        $aggregates = ChatMetric::query()
            ->selectRaw('mode')
            ->selectRaw('COUNT(*) as turns')
            ->selectRaw('AVG(tools_count) as avg_tools')
            ->selectRaw('AVG(tools_schema_chars) as avg_chars')
            ->selectRaw('AVG(tools_schema_token_estimate) as avg_token_estimate')
            ->selectRaw('AVG(latency_ms) as avg_latency_ms')
            ->selectRaw('AVG(prompt_tokens) as avg_prompt_tokens')
            ->selectRaw('AVG(completion_tokens) as avg_completion_tokens')
            ->selectRaw('AVG(cache_read_input_tokens) as avg_cache_read')
            ->selectRaw('AVG(cache_write_input_tokens) as avg_cache_write')
            ->selectRaw('AVG(reasoning_tokens) as avg_reasoning')
            ->selectRaw('AVG(embedding_tokens) as avg_embedding_tokens')
            ->selectRaw('SUM(prompt_tokens) as total_prompt_tokens')
            ->selectRaw('SUM(completion_tokens) as total_completion_tokens')
            ->selectRaw('SUM(cache_read_input_tokens) as total_cache_read')
            ->selectRaw('SUM(embedding_tokens) as total_embedding_tokens')
            ->groupBy('mode')
            ->get()
            ->keyBy('mode')
            ->map(function (ChatMetric $m) {
                $totalCost = ChatMetric::computeCost(
                    (int) ($m->total_prompt_tokens ?? 0),
                    (int) ($m->total_completion_tokens ?? 0),
                    (int) ($m->total_cache_read ?? 0),
                );

                $embeddingTotalCost = 0.0;
                if ($totalCost !== null && $m->mode === 'vector' && $m->total_embedding_tokens) {
                    $embeddingPrice = (float) config('ai.pricing.embedding_per_million', 0.02);
                    $embeddingTotalCost = ($m->total_embedding_tokens * $embeddingPrice) / 1_000_000;
                    $totalCost += $embeddingTotalCost;
                }

                $avgCost = $m->turns > 0 && $totalCost !== null ? $totalCost / (int) $m->turns : null;
                $avgEmbeddingCost = $m->turns > 0 && $m->mode === 'vector' ? $embeddingTotalCost / (int) $m->turns : null;

                return [
                    'turns' => (int) $m->turns,
                    'avg_tools' => round((float) $m->avg_tools, 2),
                    'avg_chars' => (int) round((float) $m->avg_chars),
                    'avg_token_estimate' => (int) round((float) $m->avg_token_estimate),
                    'avg_latency_ms' => (int) round((float) $m->avg_latency_ms),
                    'avg_prompt_tokens' => $m->avg_prompt_tokens !== null ? (int) round((float) $m->avg_prompt_tokens) : null,
                    'avg_completion_tokens' => $m->avg_completion_tokens !== null ? (int) round((float) $m->avg_completion_tokens) : null,
                    'avg_cache_read' => $m->avg_cache_read !== null ? (int) round((float) $m->avg_cache_read) : null,
                    'avg_cache_write' => $m->avg_cache_write !== null ? (int) round((float) $m->avg_cache_write) : null,
                    'avg_reasoning' => $m->avg_reasoning !== null ? (int) round((float) $m->avg_reasoning) : null,
                    'avg_embedding_tokens' => $m->avg_embedding_tokens !== null ? (int) round((float) $m->avg_embedding_tokens) : null,
                    'total_prompt_tokens' => $m->total_prompt_tokens !== null ? (int) $m->total_prompt_tokens : null,
                    'total_completion_tokens' => $m->total_completion_tokens !== null ? (int) $m->total_completion_tokens : null,
                    'total_embedding_tokens' => $m->total_embedding_tokens !== null ? (int) $m->total_embedding_tokens : null,
                    'avg_cost_usd' => $avgCost,
                    'total_cost_usd' => $totalCost,
                    'avg_embedding_cost' => $avgEmbeddingCost,
                    'total_embedding_cost' => $embeddingTotalCost > 0 ? $embeddingTotalCost : null,
                ];
            })
            ->all();

        $recent = ChatMetric::query()
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        return [
            'aggregates' => $aggregates,
            'recent' => $recent,
            'total' => (int) DB::table('chat_metrics')->count(),
            'pricing' => [
                'input_per_million' => (float) config('ai.pricing.input_per_million'),
                'cached_input_per_million' => (float) config('ai.pricing.cached_input_per_million'),
                'output_per_million' => (float) config('ai.pricing.output_per_million'),
                'embedding_per_million' => (float) config('ai.pricing.embedding_per_million'),
            ],
        ];
    }
}
