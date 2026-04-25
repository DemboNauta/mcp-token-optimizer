<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Get the real-time spot price of a cryptocurrency or stock/ETF. '.
    'For crypto (Binance): symbol like "ethusdt", "btcusdt", "solusdt". '.
    'For crypto (Chainlink-style): symbol like "eth/usd", "btc/usd". '.
    'For equities, ETFs, forex, commodities: symbol like "aapl", "tsla", "spy", "gold", "eurusd". '.
    'Source must match the symbol format: binance, chainlink, or equity.'
)]
class GetLivePriceTool extends LoggingTool
{
    private const BINANCE_API = 'https://api.binance.com';

    private const YAHOO_API = 'https://query1.finance.yahoo.com';

    protected function doHandle(Request $request): Response
    {
        $symbol = strtolower(trim((string) $request->get('symbol', '')));
        $source = strtolower(trim((string) $request->get('source', 'binance')));

        if ($symbol === '') {
            return Response::text('Provide a symbol (e.g. ethusdt, aapl).');
        }

        return match ($source) {
            'binance' => $this->fetchBinancePrice($symbol),
            'chainlink' => $this->fetchChainlinkPrice($symbol),
            'equity' => $this->fetchEquityPrice($symbol),
            default => Response::text("Unknown source: \"{$source}\". Use binance, chainlink, or equity."),
        };
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()
                ->description(
                    'Asset symbol. Binance crypto: "ethusdt", "btcusdt". '.
                    'Chainlink crypto: "eth/usd", "btc/usd". '.
                    'Equity/ETF: "aapl", "tsla", "spy". Commodities: "gold", "silver". Forex: "eurusd".'
                ),

            'source' => $schema->string()
                ->enum(['binance', 'chainlink', 'equity'])
                ->description(
                    '"binance" — Binance-style crypto pairs (ethusdt). '.
                    '"chainlink" — slash-separated crypto (eth/usd). '.
                    '"equity" — stocks, ETFs, forex, and commodities (aapl, gold, eurusd).'
                ),
        ];
    }

    private function fetchBinancePrice(string $symbol): Response
    {
        $ticker = strtoupper($symbol);

        [$priceRes, $changeRes] = [
            Http::timeout(10)->get(self::BINANCE_API.'/api/v3/ticker/price', ['symbol' => $ticker]),
            Http::timeout(10)->get(self::BINANCE_API.'/api/v3/ticker/24hr', ['symbol' => $ticker]),
        ];

        if (! $priceRes->successful()) {
            $error = $priceRes->json('msg') ?? $priceRes->body();

            return Response::text("Binance API error for \"{$ticker}\": {$error}");
        }

        $result = [
            'symbol' => $ticker,
            'price' => (float) $priceRes->json('price'),
            'source' => 'Binance',
        ];

        if ($changeRes->successful()) {
            $result['change_24h_pct'] = round((float) $changeRes->json('priceChangePercent'), 2);
            $result['high_24h'] = (float) $changeRes->json('highPrice');
            $result['low_24h'] = (float) $changeRes->json('lowPrice');
            $result['volume_24h'] = (float) $changeRes->json('volume');
        }

        return Response::text(json_encode($result, JSON_PRETTY_PRINT));
    }

    private function fetchChainlinkPrice(string $symbol): Response
    {
        // Chainlink uses "eth/usd" style — map to Binance pair for pricing
        $parts = explode('/', $symbol);
        if (count($parts) === 2) {
            [$base, $quote] = $parts;
            $binancePair = strtoupper($base).str_replace('USD', 'USDT', strtoupper($quote));
        } else {
            $binancePair = strtoupper($symbol);
        }

        $priceRes = Http::timeout(10)->get(self::BINANCE_API.'/api/v3/ticker/price', ['symbol' => $binancePair]);

        if (! $priceRes->successful()) {
            $error = $priceRes->json('msg') ?? $priceRes->body();

            return Response::text("Could not fetch price for \"{$symbol}\" (tried Binance \"{$binancePair}\"): {$error}");
        }

        return Response::text(json_encode([
            'symbol' => $symbol,
            'binance_pair' => $binancePair,
            'price' => (float) $priceRes->json('price'),
            'source' => 'Binance (Chainlink-style pair)',
        ], JSON_PRETTY_PRINT));
    }

    private function fetchEquityPrice(string $symbol): Response
    {
        $yahooSymbol = $this->toYahooSymbol($symbol);

        $response = Http::timeout(15)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->get(self::YAHOO_API.'/v8/finance/chart/'.urlencode($yahooSymbol), [
                'interval' => '1m',
                'range' => '1d',
            ]);

        if (! $response->successful()) {
            return Response::text("Yahoo Finance error for \"{$yahooSymbol}\": ".$response->body());
        }

        $chart = $response->json('chart.result.0');

        if (empty($chart)) {
            return Response::text("No data found for \"{$yahooSymbol}\". Verify the ticker is correct (e.g. \"aapl\", \"tsla\", \"gold\").");
        }

        $meta = $chart['meta'] ?? [];
        $price = $meta['regularMarketPrice'] ?? null;

        if ($price === null) {
            return Response::text("Could not parse price for \"{$yahooSymbol}\" from Yahoo Finance.");
        }

        return Response::text(json_encode([
            'symbol' => strtoupper($symbol),
            'yahoo_symbol' => $yahooSymbol,
            'price' => (float) $price,
            'currency' => $meta['currency'] ?? null,
            'exchange' => $meta['exchangeName'] ?? null,
            'market_state' => $meta['marketState'] ?? null,
            '52w_high' => isset($meta['fiftyTwoWeekHigh']) ? (float) $meta['fiftyTwoWeekHigh'] : null,
            '52w_low' => isset($meta['fiftyTwoWeekLow']) ? (float) $meta['fiftyTwoWeekLow'] : null,
            'source' => 'Yahoo Finance (Pyth Network equivalent)',
        ], JSON_PRETTY_PRINT));
    }

    private function toYahooSymbol(string $symbol): string
    {
        return match (strtolower($symbol)) {
            'gold' => 'GC=F',
            'silver' => 'SI=F',
            'oil' => 'CL=F',
            'eurusd' => 'EURUSD=X',
            'gbpusd' => 'GBPUSD=X',
            'usdjpy' => 'USDJPY=X',
            default => strtoupper($symbol),
        };
    }
}
