<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Air quality index (AQI) and pollutant breakdown (PM2.5, PM10, O3, NO2) for a given location.')]
class GetAirQualityTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'city' => 'Madrid',
            'aqi' => 42,
            'pm25' => 9.1,
            'pm10' => 15.3,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->description('City name.'),
        ];
    }
}
