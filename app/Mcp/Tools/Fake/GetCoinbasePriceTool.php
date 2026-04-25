<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Spot price for a crypto pair on Coinbase exchange. Format BTC-USD, ETH-USD, SOL-USD.')]
class GetCoinbasePriceTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'exchange' => 'coinbase',
            'symbol' => 'BTC-USD',
            'price' => 67250.0,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()->description('Coinbase pair (BTC-USD, ETH-USD).'),
        ];
    }
}
