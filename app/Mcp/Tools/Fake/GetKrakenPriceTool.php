<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Spot price for a crypto pair on Kraken exchange. Format XBTUSD, ETHUSD.')]
class GetKrakenPriceTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'exchange' => 'kraken',
            'symbol' => 'XBTUSD',
            'price' => 67230.0,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()->description('Kraken pair (XBTUSD, ETHUSD).'),
        ];
    }
}
