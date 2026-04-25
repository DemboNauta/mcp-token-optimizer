<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Upcoming corporate earnings reports with consensus EPS and revenue estimates.')]
class GetEarningsCalendarTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'earnings' => [

                [
                    'symbol' => 'AAPL',
                    'date' => '2026-05-01',
                    'eps_est' => 1.45,
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'symbol' => $schema->string()->description('Ticker (optional).'),
            'days' => $schema->integer()->description('Days ahead.'),
        ];
    }
}
