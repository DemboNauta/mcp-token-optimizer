<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Aggregate season statistics for a sports team: wins, losses, points, ranking, recent form.')]
class GetTeamStatsTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'team' => 'Lakers',
            'wins' => 32,
            'losses' => 18,
            'rank' => 3,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'team' => $schema->string()->description('Team name.'),
            'season' => $schema->string()->description('Season identifier, default current.'),
        ];
    }
}
