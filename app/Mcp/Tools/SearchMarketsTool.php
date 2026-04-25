<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Search active Polymarket prediction markets by keyword. '.
    'Returns market questions, current YES/NO prices, 24h volume, end dates, and token IDs. '.
    'Token IDs are required for get_market_price and get_orderbook tools.'
)]
class SearchMarketsTool extends LoggingTool
{
    private const GAMMA_API = 'https://gamma-api.polymarket.com';

    private const MAX_TEXT_LEN = 200;

    protected function doHandle(Request $request): Response
    {
        $keyword = (string) $request->get('keyword', '');
        $limit = min((int) $request->get('limit', 10), 50);
        $minVolume = (float) $request->get('min_volume', 0);
        $category = (string) $request->get('category', '');

        $params = [
            'active' => 'true',
            'closed' => 'false',
            'limit' => 100,
            'order' => 'volume24hr',
            'ascending' => 'false',
        ];

        if ($category !== '') {
            $params['tag_slug'] = strtolower($category);
        }

        $response = Http::timeout(30)->get(self::GAMMA_API.'/markets', $params);

        if (! $response->successful()) {
            return Response::text('Polymarket Gamma API error: HTTP '.$response->status());
        }

        $raw = $response->json();
        $results = [];

        foreach ($raw as $m) {
            $vol24h = (float) ($m['volume24hr'] ?? 0);

            if ($vol24h < $minVolume) {
                continue;
            }

            if ($keyword !== '') {
                $question = strtolower($m['question'] ?? '');
                $description = strtolower($m['description'] ?? '');
                $kw = strtolower($keyword);
                if (! str_contains($question, $kw) && ! str_contains($description, $kw)) {
                    continue;
                }
            }

            $outcomes = json_decode($m['outcomes'] ?? '[]', true) ?? [];
            $prices = json_decode($m['outcomePrices'] ?? '[]', true) ?? [];
            $tokenIds = json_decode($m['clobTokenIds'] ?? '[]', true) ?? [];

            $results[] = [
                'question' => $this->sanitize($m['question'] ?? ''),
                'slug' => $m['slug'] ?? '',
                'url' => 'https://polymarket.com/event/'.($m['slug'] ?? ''),
                'outcomes' => array_map(fn ($o) => $this->sanitize((string) $o), $outcomes),
                'prices' => array_map('floatval', $prices),
                'token_ids' => $tokenIds,
                'volume_24h' => $vol24h,
                'volume_total' => (float) ($m['volumeNum'] ?? 0),
                'liquidity' => (float) ($m['liquidityNum'] ?? 0),
                'end_date' => $m['endDate'] ?? '',
                'accepting_orders' => (bool) ($m['acceptingOrders'] ?? false),
            ];

            if (count($results) >= $limit) {
                break;
            }
        }

        if (empty($results)) {
            $msg = 'No active markets found';
            if ($keyword !== '') {
                $msg .= " matching keyword: \"{$keyword}\"";
            }

            return Response::text($msg.'. Try a broader keyword or remove the min_volume filter.');
        }

        return Response::text(json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'keyword' => $schema->string()
                ->description('Search keyword (e.g. "TSMC", "Bitcoin", "election", "interest rate"). Leave empty to browse top markets by volume.'),

            'limit' => $schema->integer()
                ->description('Number of results to return (1–50, default 10)')
                ->default(10),

            'min_volume' => $schema->number()
                ->description('Minimum 24h trading volume in USD (default 0)')
                ->default(0),

            'category' => $schema->string()
                ->description('Filter by category slug (e.g. "crypto", "politics", "sports", "economics")'),
        ];
    }

    private function sanitize(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $text) ?? $text;
        if (strlen($text) > self::MAX_TEXT_LEN) {
            $text = substr($text, 0, self::MAX_TEXT_LEN).'...';
        }

        return $text;
    }
}
