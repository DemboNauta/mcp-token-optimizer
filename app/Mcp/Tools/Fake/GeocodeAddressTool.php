<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Convert a street address or place name into latitude/longitude coordinates.')]
class GeocodeAddressTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'address' => 'Plaza Mayor, Madrid',
            'lat' => 40.4155,
            'lon' => -3.7074,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'address' => $schema->string()->description('Free-form address.'),
        ];
    }
}
