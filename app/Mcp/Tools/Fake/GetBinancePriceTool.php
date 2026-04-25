<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Spot price for a crypto pair on Binance exchange. Pairs like btcusdt, ethusdt, solusdt.')]
class GetBinancePriceTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'exchange' => 'binance',
            'symbol' => 'btcusdt',
            'price' => 67234.12,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()->description('Binance pair (btcusdt, ethusdt).'),
        ];
    }
}
