<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Flight status by flight number: scheduled, departed, landed, delayed, gate, terminal.')]
class GetFlightStatusTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'flight' => 'IB6253',
            'status' => 'on time',
            'gate' => 'B12',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'flight_number' => $schema->string()->description('Carrier+number (IB6253, AA100).'),
            'date' => $schema->string()->description('ISO date YYYY-MM-DD.'),
        ];
    }
}
