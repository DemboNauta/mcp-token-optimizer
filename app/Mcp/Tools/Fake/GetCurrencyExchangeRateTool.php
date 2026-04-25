<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Current FX exchange rate between two fiat currencies (EUR/USD, USD/JPY, GBP/EUR). Different from convert_currency: returns mid-market rate only.')]
class GetCurrencyExchangeRateTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'from' => 'EUR',
            'to' => 'USD',
            'rate' => 1.083,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->description('3-letter ISO code (EUR, USD).'),
            'to' => $schema->string()->description('3-letter ISO code.'),
        ];
    }
}
