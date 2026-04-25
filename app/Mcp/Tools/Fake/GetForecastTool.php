<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Multi-day weather forecast (up to 7 days) including high, low, precipitation chance and conditions per day.')]
class GetForecastTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'city' => 'Madrid',
            'days' => 3,
            'forecast' => [

                [
                    'day' => 1,
                    'high_c' => 22,
                    'low_c' => 12,
                    'precip' => 0.1,
                ],

                [
                    'day' => 2,
                    'high_c' => 24,
                    'low_c' => 13,
                    'precip' => 0.0,
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->description('City name.'),
            'days' => $schema->integer()->description('How many days ahead (1-7).'),
        ];
    }
}
