<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Get current YES/NO prices for a Polymarket market. '.
    'Accepts either a token_id (from search_markets output) or a market_slug. '.
    'Returns midpoint price, best bid/ask, spread, and last trade price. '.
    'Prices are probabilities between 0 (0%) and 1 (100%).'
)]
class GetMarketPriceTool extends LoggingTool
{
    private const GAMMA_API = 'https://gamma-api.polymarket.com';

    private const CLOB_API = 'https://clob.polymarket.com';

    protected function doHandle(Request $request): Response
    {
        $tokenId = (string) $request->get('token_id', '');
        $slug = (string) $request->get('market_slug', '');

        if ($tokenId === '' && $slug === '') {
            return Response::text('Provide either token_id or market_slug.');
        }

        $tokenIds = $tokenId !== '' ? [$tokenId] : $this->resolveSlugToTokenIds($slug);

        if (empty($tokenIds)) {
            return Response::text("No tokens found for slug: \"{$slug}\". Use search_markets to find the correct slug.");
        }

        $results = [];
        foreach ($tokenIds as $tid) {
            $price = $this->fetchPrice($tid);
            if ($price !== null) {
                $results[] = $price;
            }
        }

        if (empty($results)) {
            return Response::text('Could not fetch prices from CLOB API. The market may be inactive or the token ID invalid.');
        }

        return Response::text(json_encode($results, JSON_PRETTY_PRINT));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'token_id' => $schema->string()
                ->description('CLOB token ID from search_markets output (preferred — faster)'),

            'market_slug' => $schema->string()
                ->description('Market slug (e.g. "will-tsmc-stock-drop-10"). Use search_markets to find slugs.'),
        ];
    }

    private function resolveSlugToTokenIds(string $slug): array
    {
        $response = Http::timeout(15)->get(self::GAMMA_API.'/markets', [
            'slug' => $slug,
            'limit' => 1,
        ]);

        if (! $response->successful()) {
            return [];
        }

        $markets = $response->json();
        if (empty($markets)) {
            return [];
        }

        return json_decode($markets[0]['clobTokenIds'] ?? '[]', true) ?? [];
    }

    private function fetchPrice(string $tokenId): ?array
    {
        $midRes = Http::timeout(10)->get(self::CLOB_API.'/midpoint', ['token_id' => $tokenId]);
        $spreadRes = Http::timeout(10)->get(self::CLOB_API.'/spread', ['token_id' => $tokenId]);
        $bidRes = Http::timeout(10)->get(self::CLOB_API.'/price', ['token_id' => $tokenId, 'side' => 'BUY']);
        $askRes = Http::timeout(10)->get(self::CLOB_API.'/price', ['token_id' => $tokenId, 'side' => 'SELL']);
        $lastRes = Http::timeout(10)->get(self::CLOB_API.'/last-trade-price', ['token_id' => $tokenId]);

        if (! $midRes->successful()) {
            return null;
        }

        return [
            'token_id' => $tokenId,
            'midpoint' => (float) ($midRes->json('mid') ?? 0),
            'best_bid' => (float) ($bidRes->json('price') ?? 0),
            'best_ask' => (float) ($askRes->json('price') ?? 0),
            'spread' => (float) ($spreadRes->json('spread') ?? 0),
            'last_trade_price' => (float) ($lastRes->json('price') ?? 0),
            'last_trade_side' => $lastRes->json('side') ?? '',
        ];
    }
}
