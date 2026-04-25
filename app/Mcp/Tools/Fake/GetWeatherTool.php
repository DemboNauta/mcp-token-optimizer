<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Return the current weather for a city: temperature, humidity, conditions, wind. Use for "what is the weather in X" or "is it raining in X" questions.')]
class GetWeatherTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'city' => 'Madrid',
            'temp_c' => 18.4,
            'humidity' => 62,
            'conditions' => 'partly cloudy',
            'wind_kmh' => 12,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->description('City name (e.g. "Madrid", "Tokyo").'),
            'units' => $schema->string()->description('Temperature units: "metric" (default) or "imperial".'),
        ];
    }
}
