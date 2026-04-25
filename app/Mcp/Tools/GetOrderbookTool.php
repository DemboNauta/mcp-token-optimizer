<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Fetch the full order book for a Polymarket token. '.
    'Shows top bid/ask levels, spread, midpoint, and total liquidity depth. '.
    'Use this to assess market depth before trading or to find wide-spread opportunities. '.
    'Requires a token_id from search_markets output.'
)]
class GetOrderbookTool extends LoggingTool
{
    private const CLOB_API = 'https://clob.polymarket.com';

    protected function doHandle(Request $request): Response
    {
        $tokenId = (string) $request->get('token_id', '');
        $depth = min((int) $request->get('depth', 10), 20);

        if ($tokenId === '') {
            return Response::text('token_id is required. Use search_markets to get token IDs.');
        }

        $response = Http::timeout(15)->get(self::CLOB_API.'/book', ['token_id' => $tokenId]);

        if (! $response->successful()) {
            return Response::text('CLOB API error: HTTP '.$response->status().'. Check that the token_id is valid.');
        }

        $data = $response->json();

        $bids = array_map(
            fn ($b) => ['price' => (float) $b['price'], 'size' => (float) $b['size']],
            $data['bids'] ?? []
        );
        $asks = array_map(
            fn ($a) => ['price' => (float) $a['price'], 'size' => (float) $a['size']],
            $data['asks'] ?? []
        );

        usort($bids, fn ($a, $b) => $b['price'] <=> $a['price']);
        usort($asks, fn ($a, $b) => $a['price'] <=> $b['price']);

        $bestBid = $bids[0]['price'] ?? 0.0;
        $bestAsk = $asks[0]['price'] ?? 1.0;
        $spread = round($bestAsk - $bestBid, 6);
        $midpoint = round(($bestAsk + $bestBid) / 2, 6);

        $bidDepth = round(array_sum(array_column($bids, 'size')), 2);
        $askDepth = round(array_sum(array_column($asks, 'size')), 2);

        $result = [
            'token_id' => $tokenId,
            'asset_id' => $data['asset_id'] ?? $tokenId,
            'best_bid' => $bestBid,
            'best_ask' => $bestAsk,
            'spread' => $spread,
            'midpoint' => $midpoint,
            'bid_depth_total' => $bidDepth,
            'ask_depth_total' => $askDepth,
            'bids' => array_slice($bids, 0, $depth),
            'asks' => array_slice($asks, 0, $depth),
            'total_bid_levels' => count($bids),
            'total_ask_levels' => count($asks),
        ];

        return Response::text(json_encode($result, JSON_PRETTY_PRINT));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'token_id' => $schema->string()
                ->description('CLOB token ID from search_markets output')
                ->required(),

            'depth' => $schema->integer()
                ->description('Number of price levels to return per side (1–20, default 10)')
                ->default(10),
        ];
    }
}
