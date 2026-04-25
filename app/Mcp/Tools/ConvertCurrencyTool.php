<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description(
    'Convert an amount between currencies using live exchange rates from the European Central Bank (via Frankfurter). '.
    'Defaults to converting USD → EUR. Supports any ISO 4217 currency codes (USD, EUR, GBP, JPY, etc.). '.
    'Returns the converted amount and the exchange rate used.'
)]
class ConvertCurrencyTool extends LoggingTool
{
    private const FRANKFURTER_API = 'https://api.frankfurter.app';

    protected function doHandle(Request $request): Response
    {
        $amount = (float) $request->get('amount', 1.0);
        $from = strtoupper((string) $request->get('from', 'USD'));
        $to = strtoupper((string) $request->get('to', 'EUR'));

        if ($amount <= 0) {
            return Response::text('Amount must be greater than 0.');
        }

        if ($from === $to) {
            return Response::text(json_encode([
                'from' => $from,
                'to' => $to,
                'amount' => $amount,
                'converted' => $amount,
                'exchange_rate' => 1.0,
                'note' => 'Same currency — no conversion needed.',
            ], JSON_PRETTY_PRINT));
        }

        $response = Http::timeout(10)->get(self::FRANKFURTER_API.'/latest', [
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
        ]);

        if (! $response->successful()) {
            $error = $response->json('message') ?? $response->body();

            return Response::text("Exchange rate API error: {$error}");
        }

        $data = $response->json();
        $converted = $data['rates'][$to] ?? null;

        if ($converted === null) {
            return Response::text("Could not find rate for currency: {$to}. Check that the currency code is valid (ISO 4217).");
        }

        $rate = round($converted / $amount, 6);

        return Response::text(json_encode([
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
            'converted' => round($converted, 4),
            'exchange_rate' => $rate,
            'date' => $data['date'] ?? null,
            'source' => 'European Central Bank via Frankfurter',
        ], JSON_PRETTY_PRINT));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'amount' => $schema->number()
                ->description('Amount to convert (default: 1)'),

            'from' => $schema->string()
                ->description('Source currency ISO code (default: USD). E.g. USD, GBP, JPY.'),

            'to' => $schema->string()
                ->description('Target currency ISO code (default: EUR). E.g. EUR, GBP, JPY.'),
        ];
    }
}
