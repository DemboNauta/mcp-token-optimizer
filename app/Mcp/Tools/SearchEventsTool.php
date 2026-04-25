<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Search Polymarket events — grouped multi-outcome markets like "What price will ETH hit in April?" or "Who will win the 2028 election?". '.
    'Each event contains multiple child markets with individual YES/NO prices and token IDs. '.
    'Use this tool when searching for price-target series, election candidates, or any market group. '.
    'Returns event title, description, all child market questions with prices, and token IDs for each outcome.'
)]
class SearchEventsTool extends LoggingTool
{
    private const GAMMA_API = 'https://gamma-api.polymarket.com';

    private const MAX_TEXT_LEN = 300;

    protected function doHandle(Request $request): Response
    {
        $keyword = (string) $request->get('keyword', '');
        $limit = min((int) $request->get('limit', 10), 50);
        $minVolume = (float) $request->get('min_volume', 0);
        $category = (string) $request->get('category', '');

        $params = [
            'active' => 'true',
            'closed' => 'false',
            'limit' => 200,
            'order' => 'volume',
            'ascending' => 'false',
        ];

        if ($category !== '') {
            $params['tag_slug'] = strtolower($category);
        }

        $response = Http::timeout(30)->get(self::GAMMA_API.'/events', $params);

        if (! $response->successful()) {
            return Response::text('Polymarket Gamma API error: HTTP '.$response->status());
        }

        $raw = $response->json();
        $results = [];

        foreach ($raw as $event) {
            $volume = (float) ($event['volume'] ?? 0);

            if ($volume < $minVolume) {
                continue;
            }

            if ($keyword !== '') {
                $title = strtolower($event['title'] ?? '');
                $description = strtolower($event['description'] ?? '');
                $kw = strtolower($keyword);
                if (! str_contains($title, $kw) && ! str_contains($description, $kw)) {
                    continue;
                }
            }

            $childMarkets = [];
            foreach ($event['markets'] ?? [] as $m) {
                if (! ($m['active'] ?? false)) {
                    continue;
                }

                $outcomes = json_decode($m['outcomes'] ?? '[]', true) ?? [];
                $prices = json_decode($m['outcomePrices'] ?? '[]', true) ?? [];
                $tokenIds = json_decode($m['clobTokenIds'] ?? '[]', true) ?? [];

                $childMarkets[] = [
                    'question' => $this->sanitize($m['question'] ?? ''),
                    'group_item' => $this->sanitize($m['groupItemTitle'] ?? ''),
                    'outcomes' => array_map(fn ($o) => $this->sanitize((string) $o), $outcomes),
                    'prices' => array_map('floatval', $prices),
                    'token_ids' => $tokenIds,
                    'volume_24h' => (float) ($m['volume24hr'] ?? 0),
                    'volume_total' => (float) ($m['volumeNum'] ?? 0),
                    'liquidity' => (float) ($m['liquidityNum'] ?? 0),
                    'end_date' => $m['endDate'] ?? '',
                    'accepting_orders' => (bool) ($m['acceptingOrders'] ?? false),
                ];
            }

            if (empty($childMarkets)) {
                continue;
            }

            $results[] = [
                'event_title' => $this->sanitize($event['title'] ?? ''),
                'event_slug' => $event['slug'] ?? '',
                'url' => 'https://polymarket.com/event/'.($event['slug'] ?? ''),
                'description' => $this->sanitize($event['description'] ?? ''),
                'volume_total' => $volume,
                'liquidity' => (float) ($event['liquidity'] ?? 0),
                'markets_count' => count($childMarkets),
                'markets' => $childMarkets,
            ];

            if (count($results) >= $limit) {
                break;
            }
        }

        if (empty($results)) {
            $msg = 'No active events found';
            if ($keyword !== '') {
                $msg .= " matching keyword: \"{$keyword}\"";
            }

            return Response::text($msg.'. Try a broader keyword, remove min_volume, or use search_markets for individual binary markets.');
        }

        return Response::text(json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'keyword' => $schema->string()
                ->description('Search keyword to match against event titles and descriptions (e.g. "Ethereum", "ETH", "Bitcoin price", "election 2028"). Leave empty to browse top events by volume.'),

            'limit' => $schema->integer()
                ->description('Number of events to return (1–50, default 10)')
                ->default(10),

            'min_volume' => $schema->number()
                ->description('Minimum total trading volume in USD (default 0)')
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
