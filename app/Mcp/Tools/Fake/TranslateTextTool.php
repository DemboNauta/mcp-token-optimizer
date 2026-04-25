<?php

namespace App\Mcp\Tools\Fake;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Translate text between languages.')]
class TranslateTextTool extends FakeTool
{
    protected function fakePayload(Request $request): array
    {
        return [
            'target' => 'es',
            'translated' => 'Hola mundo',
        ];
    }

    public function paramSchema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('Text to translate.'),
            'target' => $schema->string()->description('Target language code.'),
        ];
    }
}
