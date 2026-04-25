<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Live or recent score for a sports match across football, basketball, baseball, NFL. Use to answer "who won X vs Y" or "current score of X game".')]
class GetSportsScoreTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'match' => 'Lakers vs Celtics',
            'score' => '102-99',
            'status' => 'final',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'team' => $schema->string()->description('Team name or pair (e.g. "Lakers vs Celtics").'),
            'league' => $schema->string()->description('League slug (nba, nfl, laliga, premier-league, mlb).'),
        ];
    }
}
