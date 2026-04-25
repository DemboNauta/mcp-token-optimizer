<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Upcoming match fixtures for a team or league within a date range.')]
class GetMatchScheduleTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'league' => 'nba',
            'matches' => [

                [
                    'home' => 'Lakers',
                    'away' => 'Heat',
                    'date' => '2026-04-26',
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'league' => $schema->string()->description('League slug.'),
            'days' => $schema->integer()->description('Days from today to scan.'),
        ];
    }
}
