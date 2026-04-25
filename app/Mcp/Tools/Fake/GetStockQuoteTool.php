<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Current stock or ETF price quote: last, bid, ask, day high/low, volume. Use for traditional equities and ETFs (AAPL, MSFT, SPY).')]
class GetStockQuoteTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'symbol' => 'AAPL',
            'last' => 187.42,
            'bid' => 187.4,
            'ask' => 187.44,
            'volume' => 53210000,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()->description('Ticker symbol (AAPL, MSFT, SPY...).'),
        ];
    }
}
