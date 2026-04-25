<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Sentiment analysis (positive/neutral/negative score) on recent news for a company, ticker or topic.')]
class GetNewsSentimentTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'query' => 'TSLA',
            'sentiment' => 0.18,
            'volume' => 124,
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Subject to analyze (company, ticker, topic).'),
            'window' => $schema->string()->description('Time window: 24h, 7d, 30d.'),
        ];
    }
}
