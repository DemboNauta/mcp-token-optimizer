<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Current moon phase, illumination percentage and next full/new moon dates.')]
class GetMoonPhaseTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'phase' => 'waxing gibbous',
            'illumination' => 0.78,
            'next_full' => '2026-05-01',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'date' => $schema->string()->description('ISO date (default today).'),
        ];
    }
}
