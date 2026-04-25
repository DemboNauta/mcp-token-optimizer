<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Convert latitude/longitude coordinates into a human-readable address.')]
class ReverseGeocodeTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'lat' => 40.4155,
            'lon' => -3.7074,
            'address' => 'Plaza Mayor, Madrid, Spain',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'lat' => $schema->number()->description('Latitude.'),
            'lon' => $schema->number()->description('Longitude.'),
        ];
    }
}
