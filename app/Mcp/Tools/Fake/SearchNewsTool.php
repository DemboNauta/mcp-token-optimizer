<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Full-text search over global news articles by keyword, language and date range.')]
class SearchNewsTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'results' => [

                [
                    'title' => 'Result 1',
                    'url' => 'https://example.com/1',
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'keyword' => $schema->string()->description('Search keyword.'),
            'from' => $schema->string()->description('ISO date YYYY-MM-DD.'),
            'lang' => $schema->string()->description('Language code en, es, fr...'),
        ];
    }
}
