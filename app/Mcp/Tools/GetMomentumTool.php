<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Scan Polymarket for momentum signals: markets with unusual volume surges, '.
    'strong directional price movement, or high activity relative to liquidity. '.
    'Uses Gamma API only (fast, no CLOB calls needed). '.
    'Returns markets ranked by a composite momentum score.'
)]
class GetMomentumTool extends LoggingTool
{
    private const GAMMA_API = 'https://gamma-api.polymarket.com';

    protected function doHandle(Request $request): \Generator
    {
        $limit = min((int) $request->get('limit', 200), 500);
        $minVolume = (float) $request->get('min_volume', 1000);
        $minScore = (float) $request->get('min_score', 0.1);
        $topN = min((int) $request->get('top', 15), 50);

        $signals = [];
        $offset = 0;
        $fetched = 0;

        while ($fetched < $limit) {
            $response = Http::timeout(15)->get(self::GAMMA_API.'/markets', [
                'active' => 'true',
                'closed' => 'false',
                'limit' => 100,
                'offset' => $offset,
            ]);

            if (! $response->successful()) {
                break;
            }

            $batch = $response->json() ?? [];
            if (empty($batch)) {
                break;
            }

            foreach ($batch as $market) {
                $vol24h = (float) ($market['volume24hr'] ?? 0);
                if ($vol24h < $minVolume) {
                    continue;
                }

                $sig = $this->computeSignal($market);
                if ($sig !== null && $sig['momentum_score'] >= $minScore) {
                    $signals[] = $sig;
                }
            }

            $fetched += count($batch);
            $offset += 100;

            yield Response::notification('processing/progress', [
                'fetched' => $fetched,
                'limit' => $limit,
                'signals' => count($signals),
            ]);

            if (count($batch) < 100) {
                break;
            }
        }

        if (empty($signals)) {
            yield Response::text(
                "No momentum signals found (min_volume=\${$minVolume}, min_score={$minScore}). ".
                'Try lowering the thresholds.'
            );

            return;
        }

        usort($signals, fn ($a, $b) => $b['momentum_score'] <=> $a['momentum_score']);
        $top = array_slice($signals, 0, $topN);

        yield Response::text(json_encode([
            'markets_scanned' => $fetched,
            'signals_found' => count($signals),
            'showing_top' => count($top),
            'signals' => $top,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()
                ->description('Max markets to scan from Gamma API (default 200, max 500)')
                ->default(200),

            'min_volume' => $schema->number()
                ->description('Minimum 24h volume in USD to consider (default $1,000)')
                ->default(1000),

            'min_score' => $schema->number()
                ->description('Minimum composite momentum score to include (0–3+, default 0.1)')
                ->default(0.1),

            'top' => $schema->integer()
                ->description('Number of top results to return (default 15, max 50)')
                ->default(15),
        ];
    }

    private function computeSignal(array $market): ?array
    {
        $vol24h = (float) ($market['volume24hr'] ?? 0);
        $vol1wk = (float) ($market['volume1wk'] ?? 0);
        $liquidity = (float) ($market['liquidityNum'] ?? 0);

        if ($vol24h <= 0 && $vol1wk <= 0) {
            return null;
        }

        $rawPrices = $market['outcomePrices'] ?? null;
        if (! $rawPrices) {
            return null;
        }

        $prices = json_decode($rawPrices, true) ?? [];
        if (empty($prices)) {
            return null;
        }

        $yesPrice = (float) $prices[0];
        $dailyAvg7d = $vol1wk > 0 ? $vol1wk / 7.0 : 0;
        $volumeRatio = $dailyAvg7d > 0 ? $vol24h / $dailyAvg7d : 0.0;
        $priceExtremity = abs($yesPrice - 0.5) * 2.0;
        $volLiqRatio = $liquidity > 0 ? $vol24h / $liquidity : 0;

        $score = 0.0;
        if ($volumeRatio > 1.0) {
            $score += min(($volumeRatio - 1.0) * 0.4, 2.0);
        }
        if ($volLiqRatio > 1.0) {
            $score += min(($volLiqRatio - 1.0) * 0.3, 1.5);
        }
        if ($priceExtremity > 0.6) {
            $score += ($priceExtremity - 0.6) * 0.3;
        }

        if ($score <= 0) {
            return null;
        }

        $volumeSignal = match (true) {
            $volumeRatio >= 3.0 => 'VOLUME_SURGE',
            $volumeRatio >= 1.5 => 'ELEVATED_VOLUME',
            default => 'NORMAL_VOLUME',
        };

        $direction = match (true) {
            $yesPrice >= 0.85 => 'STRONG_YES',
            $yesPrice >= 0.65 => 'LEANING_YES',
            $yesPrice <= 0.15 => 'STRONG_NO',
            $yesPrice <= 0.35 => 'LEANING_NO',
            default => 'NEUTRAL',
        };

        return [
            'question' => $this->truncate($market['question'] ?? 'Unknown'),
            'slug' => $market['slug'] ?? '',
            'url' => 'https://polymarket.com/event/'.($market['slug'] ?? ''),
            'yes_price' => $yesPrice,
            'direction' => $direction,
            'volume_24h' => round($vol24h, 2),
            'daily_avg_7d' => round($dailyAvg7d, 2),
            'volume_ratio' => round($volumeRatio, 2),
            'volume_signal' => $volumeSignal,
            'liquidity' => round($liquidity, 2),
            'vol_liq_ratio' => round($volLiqRatio, 2),
            'momentum_score' => round($score, 4),
        ];
    }

    private function truncate(string $text, int $max = 80): string
    {
        return strlen($text) > $max ? substr($text, 0, $max).'...' : $text;
    }
}
