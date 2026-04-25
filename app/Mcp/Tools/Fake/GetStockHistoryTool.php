<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Historical OHLCV stock candles for a ticker over a date range and resolution (1d, 1h, 5m).')]
class GetStockHistoryTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'symbol' => 'AAPL',
            'candles' => [

                [
                    't' => '2026-04-24',
                    'o' => 185,
                    'h' => 188,
                    'l' => 184,
                    'c' => 187,
                    'v' => 51000000,
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()->description('Ticker symbol.'),
            'range' => $schema->string()->description('Range: 1d, 5d, 1mo, 6mo, 1y.'),
            'interval' => $schema->string()->description('Interval: 1m, 5m, 1h, 1d.'),
        ];
    }
}
