<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Timezone, UTC offset and current local time for given coordinates or city.')]
class GetTimezoneTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'tz' => 'Europe/Madrid',
            'offset' => '+02:00',
            'local_time' => '2026-04-25T16:34:00',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->description('City or coordinates.'),
        ];
    }
}
