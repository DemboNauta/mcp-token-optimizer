<?php

namespace App\Console\Commands;

use App\Services\McpToolIndexer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('mcp:tools:index {--force : Re-embed every tool ignoring the content hash}')]
#[Description('Embed every MCP tool registered on PolymarketServer into the vector store.')]
class IndexMcpTools extends Command
{
    public function handle(McpToolIndexer $indexer): int
    {
        $force = (bool) $this->option('force');
        $report = $indexer->index(force: $force);

        if ($report === []) {
            $this->info('No tools found.');

            return self::SUCCESS;
        }

        $rows = array_map(static fn (array $entry) => [
            class_basename($entry['tool_class']),
            $entry['status'],
        ], $report);

        $this->table(['Tool', 'Status'], $rows);
        $embedded = count(array_filter($report, fn ($r) => $r['status'] === 'embedded'));
        $skipped = count(array_filter($report, fn ($r) => $r['status'] === 'skipped'));

        $this->info("Embedded: {$embedded}  Skipped: {$skipped}");

        return self::SUCCESS;
    }
}
