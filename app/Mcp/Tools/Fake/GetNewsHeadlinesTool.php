<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Latest news headlines filtered by topic, country or category. Use for "what is happening in X" or "latest news on Y".')]
class GetNewsHeadlinesTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'headlines' => [

                [
                    'title' => 'Sample headline',
                    'source' => 'Reuters',
                    'url' => 'https://example.com',
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()->description('Topic keyword.'),
            'country' => $schema->string()->description('ISO country code (us, gb, es...).'),
            'limit' => $schema->integer()->description('How many headlines to return.'),
        ];
    }
}
