<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Sunrise and sunset times for a given location and date.')]
class GetSunsetTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'city' => 'Madrid',
            'sunrise' => '07:21',
            'sunset' => '20:54',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->description('City or coordinates.'),
            'date' => $schema->string()->description('ISO date.'),
        ];
    }
}
