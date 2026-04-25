<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Public holidays for a country and year.')]
class GetHolidaysTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'country' => 'ES',
            'year' => 2026,
            'holidays' => [

                [
                    'date' => '2026-01-01',
                    'name' => 'New Year',
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'country' => $schema->string()->description('ISO country code.'),
            'year' => $schema->integer()->description('Calendar year.'),
        ];
    }
}
