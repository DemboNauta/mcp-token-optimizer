<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Short Wikipedia summary for a topic or person.')]
class GetWikipediaSummaryTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'topic' => 'Polymarket',
            'summary' => 'Decentralized prediction market platform.',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()->description('Article title or query.'),
            'lang' => $schema->string()->description('Language code (en, es...).'),
        ];
    }
}
