<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Search hotels in a destination by check-in/out, guests, max price.')]
class SearchHotelsTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'city' => 'Lisbon',
            'hotels' => [

                [
                    'name' => 'Hotel Sample',
                    'price' => 120,
                    'stars' => 4,
                ],
            ],
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->description('Destination city.'),
            'check_in' => $schema->string()->description('YYYY-MM-DD.'),
            'check_out' => $schema->string()->description('YYYY-MM-DD.'),
            'guests' => $schema->integer()->description('Number of guests.'),
        ];
    }
}
