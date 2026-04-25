<?php

namespace App\Services;

use App\Mcp\Servers\PolymarketServer;
use App\Models\McpToolEmbedding;
use Laravel\Ai\Embeddings;
use Laravel\Mcp\Server\Tool as McpTool;

class McpToolIndexer
{
    /**
     * Index every tool registered on PolymarketServer. Returns a per-tool report.
     *
     * @return array<int, array{tool_class: class-string, status: string}>
     */
    public function index(bool $force = false): array
    {
        $report = [];
        $toBuild = [];

        foreach (PolymarketServer::toolClasses() as $toolClass) {
            /** @var McpTool $tool */
            $tool = app($toolClass);

            $document = $this->buildDocument($tool);
            $hash = hash('sha256', $document['text']);

            $existing = McpToolEmbedding::find($toolClass);

            if (! $force && $existing && $existing->content_hash === $hash) {
                $report[] = ['tool_class' => $toolClass, 'status' => 'skipped'];

                continue;
            }

            $toBuild[$toolClass] = [
                'document' => $document,
                'hash' => $hash,
                'tool' => $tool,
            ];
        }

        if ($toBuild === []) {
            return $report;
        }

        $inputs = array_map(fn ($entry) => $entry['document']['text'], $toBuild);
        $model = (string) config('ai.mcp_tool_retrieval.embedding_model');
        $dimensions = (int) config('ai.mcp_tool_retrieval.embedding_dimensions');
        $provider = (string) config('ai.default_for_embeddings', 'openai');

        $response = Embeddings::for(array_values($inputs))
            ->dimensions($dimensions)
            ->generate(provider: $provider, model: $model);

        $vectors = $response->embeddings;
        $i = 0;

        foreach ($toBuild as $toolClass => $entry) {
            McpToolEmbedding::updateOrCreate(
                ['tool_class' => $toolClass],
                [
                    'name' => $entry['tool']->name(),
                    'description' => $entry['tool']->description() ?? '',
                    'document' => $entry['document'],
                    'content_hash' => $entry['hash'],
                    'embedding' => $vectors[$i] ?? [],
                    'provider' => $response->meta->provider ?? $provider,
                    'model' => $response->meta->model ?? $model,
                    'dimensions' => count($vectors[$i] ?? []),
                    'embedded_at' => now(),
                ]
            );

            $report[] = [
                'tool_class' => $toolClass,
                'status' => 'embedded',
            ];

            $i++;
        }

        return $report;
    }

    /**
     * Build the text document for a single tool.
     *
     * @return array{name: string, description: string, schema: array<string, mixed>, text: string}
     */
    private function buildDocument(McpTool $tool): array
    {
        $array = $tool->toArray();
        $name = (string) $array['name'];
        $description = (string) ($array['description'] ?? '');
        $schema = $array['inputSchema'] ?? [];

        $paramText = $this->flattenSchemaDescriptions($schema);

        $text = trim(sprintf(
            "Tool: %s\nDescription: %s\nParameters: %s",
            $name,
            $description,
            $paramText
        ));

        return [
            'name' => $name,
            'description' => $description,
            'schema' => is_array($schema) ? $schema : [],
            'text' => $text,
        ];
    }

    /**
     * Flatten parameter descriptions from a JSON Schema into a single line.
     */
    private function flattenSchemaDescriptions(mixed $schema): string
    {
        if (! is_array($schema) || ! isset($schema['properties']) || ! is_array($schema['properties'])) {
            return '';
        }

        $parts = [];

        foreach ($schema['properties'] as $field => $spec) {
            if (! is_array($spec)) {
                continue;
            }

            $desc = (string) ($spec['description'] ?? '');
            $parts[] = trim("{$field}: {$desc}");
        }

        return implode(' | ', $parts);
    }
}
