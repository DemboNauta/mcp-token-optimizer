<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMetric extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'selected_tools' => 'array',
            'scored_tools' => 'array',
        ];
    }

    /**
     * Compute the USD cost of a single turn given (prompt, completion, cache_read).
     * Input tokens already include the cache_read tokens — discount the cached
     * portion at the cached rate, charge the rest at the full input rate.
     */
    public static function computeCost(?int $promptTokens, ?int $completionTokens, ?int $cacheReadTokens): ?float
    {
        if ($promptTokens === null && $completionTokens === null) {
            return null;
        }

        $inputPrice = (float) config('ai.pricing.input_per_million', 0.20);
        $cachedPrice = (float) config('ai.pricing.cached_input_per_million', 0.05);
        $outputPrice = (float) config('ai.pricing.output_per_million', 0.50);

        $prompt = $promptTokens ?? 0;
        $completion = $completionTokens ?? 0;
        $cacheRead = $cacheReadTokens ?? 0;
        $billableInput = max(0, $prompt - $cacheRead);

        $total = ($billableInput * $inputPrice + $cacheRead * $cachedPrice + $completion * $outputPrice) / 1_000_000;
        
        return $total;
    }

    public function getCostUsdAttribute(): ?float
    {
        $cost = self::computeCost(
            $this->prompt_tokens,
            $this->completion_tokens,
            $this->cache_read_input_tokens,
        );

        if ($cost !== null && $this->mode === 'vector' && $this->embedding_tokens !== null) {
            $embeddingPrice = (float) config('ai.pricing.embedding_per_million', 0.02);
            $cost += ($this->embedding_tokens * $embeddingPrice) / 1_000_000;
        }

        return $cost;
    }
}
