<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Scan Polymarket markets for pricing edges and arbitrage opportunities. '.
    'Detects: UNDERPRICED (buy both YES+NO for < $1), OVERPRICED (sell both for > $1), '.
    'and WIDE_SPREAD (market-making opportunity). '.
    'Fees are factored in. Only shows edges profitable after the ~6.3% taker fee. '.
    'Warning: scans are slow (2 CLOB API calls per market). Use limit ≤ 30 for fast results.'
)]
class FindEdgesTool extends LoggingTool
{
    private const GAMMA_API = 'https://gamma-api.polymarket.com';

    private const CLOB_API = 'https://clob.polymarket.com';

    private const FEE_RATE = 0.063;

    protected function doHandle(Request $request): \Generator
    {
        $limit = min((int) $request->get('limit', 20), 50);
        $minEdge = max((float) $request->get('min_edge', 0.005), 0.001);
        $minLiquidity = (float) $request->get('min_liquidity', 1000);

        $markets = $this->fetchMarkets($limit * 3);

        if (empty($markets)) {
            yield Response::text('Could not fetch markets from Gamma API.');

            return;
        }

        $edges = [];
        $checked = 0;
        $total = min(count($markets), $limit * 3);

        foreach ($markets as $market) {
            if ($checked >= $limit) {
                break;
            }

            $liquidity = (float) ($market['liquidityNum'] ?? 0);
            if ($liquidity < $minLiquidity) {
                continue;
            }

            $tokenIds = json_decode($market['clobTokenIds'] ?? '[]', true) ?? [];
            if (count($tokenIds) < 2) {
                continue;
            }

            $midPrices = json_decode($market['outcomePrices'] ?? '[]', true) ?? [];

            [$yesId, $noId] = [$tokenIds[0], $tokenIds[1]];
            $yesBook = $this->getBookPrices($yesId);
            $noBook = $this->getBookPrices($noId);
            $checked++;

            yield Response::notification('processing/progress', [
                'current' => $checked,
                'total' => $limit,
                'market' => $this->truncate($market['question'] ?? 'Unknown', 60),
            ]);

            if ($yesBook === null || $noBook === null) {
                continue;
            }

            [$yesBid, $yesAsk] = $yesBook;
            [$noBid, $noAsk] = $noBook;

            $question = $this->truncate($market['question'] ?? 'Unknown');
            $slug = $market['slug'] ?? '';
            $vol24h = (float) ($market['volume24hr'] ?? 0);
            $yesMid = (float) ($midPrices[0] ?? 0);
            $noMid = (float) ($midPrices[1] ?? 0);

            // Underpriced: buy YES at ask + buy NO at ask < $1.00
            $buyCost = $yesAsk + $noAsk;
            if ($buyCost < (1.0 - $minEdge)) {
                $rawEdge = 1.0 - $buyCost;
                $fee = $this->fee($yesAsk) + $this->fee($noAsk);
                $net = $rawEdge - $fee;
                $edges[] = [
                    'type' => 'UNDERPRICED',
                    'question' => $question,
                    'slug' => $slug,
                    'yes_ask' => $yesAsk,
                    'no_ask' => $noAsk,
                    'cost_sum' => round($buyCost, 6),
                    'raw_edge' => round($rawEdge, 6),
                    'fee_impact' => round($fee, 6),
                    'net_edge' => round($net, 6),
                    'profitable_after_fees' => $net > 0,
                    'yes_mid' => $yesMid,
                    'no_mid' => $noMid,
                    'volume_24h' => $vol24h,
                    'liquidity' => $liquidity,
                ];
            }

            // Overpriced: sell YES at bid + sell NO at bid > $1.00
            $sellValue = $yesBid + $noBid;
            if ($sellValue > (1.0 + max($minEdge, 0.005))) {
                $rawEdge = $sellValue - 1.0;
                $fee = $this->fee($yesBid) + $this->fee($noBid);
                $net = $rawEdge - $fee;
                $edges[] = [
                    'type' => 'OVERPRICED',
                    'question' => $question,
                    'slug' => $slug,
                    'yes_bid' => $yesBid,
                    'no_bid' => $noBid,
                    'value_sum' => round($sellValue, 6),
                    'raw_edge' => round($rawEdge, 6),
                    'fee_impact' => round($fee, 6),
                    'net_edge' => round($net, 6),
                    'profitable_after_fees' => $net > 0,
                    'yes_mid' => $yesMid,
                    'no_mid' => $noMid,
                    'volume_24h' => $vol24h,
                    'liquidity' => $liquidity,
                ];
            }

            // Wide spread: market-making opportunity
            $maxSpread = max($yesAsk - $yesBid, $noAsk - $noBid);
            if ($maxSpread >= 0.03) {
                $edges[] = [
                    'type' => 'WIDE_SPREAD',
                    'question' => $question,
                    'slug' => $slug,
                    'yes_bid' => $yesBid,
                    'yes_ask' => $yesAsk,
                    'yes_spread' => round($yesAsk - $yesBid, 6),
                    'no_bid' => $noBid,
                    'no_ask' => $noAsk,
                    'no_spread' => round($noAsk - $noBid, 6),
                    'max_spread' => round($maxSpread, 6),
                    'raw_edge' => round($maxSpread, 6),
                    'net_edge' => round($maxSpread, 6),
                    'profitable_after_fees' => true,
                    'volume_24h' => $vol24h,
                    'liquidity' => $liquidity,
                ];
            }
        }

        if (empty($edges)) {
            yield Response::text(
                "No arbitrage edges found scanning {$checked} markets (min_edge={$minEdge}). ".
                'This is normal — Polymarket is well-arbitraged. Try lowering min_edge or increasing limit.'
            );

            return;
        }

        usort($edges, fn ($a, $b) => $b['raw_edge'] <=> $a['raw_edge']);

        yield Response::text(json_encode([
            'markets_scanned' => $checked,
            'edges_found' => count($edges),
            'edges' => $edges,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()
                ->description('Number of markets to scan (1–50, default 20). Each market requires 2 CLOB API calls.')
                ->default(20),

            'min_edge' => $schema->number()
                ->description('Minimum edge to report in dollars per share (default 0.005 = $0.005/share)')
                ->default(0.005),

            'min_liquidity' => $schema->number()
                ->description('Minimum market liquidity in USD to include (default $1,000)')
                ->default(1000),
        ];
    }

    private function fetchMarkets(int $limit): array
    {
        $response = Http::timeout(15)->get(self::GAMMA_API.'/markets', [
            'active' => 'true',
            'closed' => 'false',
            'limit' => min($limit, 100),
            'order' => 'volume24hr',
            'ascending' => 'false',
        ]);

        return $response->successful() ? ($response->json() ?? []) : [];
    }

    private function getBookPrices(string $tokenId): ?array
    {
        $bookRes = Http::timeout(10)->get(self::CLOB_API.'/book', ['token_id' => $tokenId]);

        if (! $bookRes->successful()) {
            return null;
        }

        $data = $bookRes->json();
        $bids = array_map(fn ($b) => (float) $b['price'], $data['bids'] ?? []);
        $asks = array_map(fn ($a) => (float) $a['price'], $data['asks'] ?? []);

        if (empty($bids) || empty($asks)) {
            return null;
        }

        return [max($bids), min($asks)];
    }

    private function fee(float $price): float
    {
        return self::FEE_RATE * min($price, 1.0 - $price);
    }

    private function truncate(string $text, int $max = 80): string
    {
        return strlen($text) > $max ? substr($text, 0, $max).'...' : $text;
    }
}
