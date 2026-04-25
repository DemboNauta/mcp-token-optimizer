<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MCP Tool Retrieval — Metrics</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; margin: 24px; background: #0d1117; color: #e6edf3; }
        h1 { margin-top: 0; }
        h2 { margin-top: 32px; border-bottom: 1px solid #30363d; padding-bottom: 8px; }
        table { border-collapse: collapse; width: 100%; margin-top: 16px; font-size: 13px; }
        th, td { border: 1px solid #30363d; padding: 8px 10px; text-align: left; }
        th { background: #161b22; font-weight: 600; }
        tr:nth-child(even) td { background: #11161d; }
        .mode-vector { color: #56d364; font-weight: 600; }
        .mode-all { color: #f78166; font-weight: 600; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; }
        .badge-vector { background: #1a2e1f; color: #56d364; }
        .badge-all { background: #3a1d1d; color: #f78166; }
        .muted { color: #7d8590; }
        .panel { background: #161b22; border: 1px solid #30363d; border-radius: 8px; padding: 16px; margin-top: 16px; }
        .stat-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .stat { padding: 12px 14px; background: #0d1117; border: 1px solid #30363d; border-radius: 6px; }
        .stat .label { font-size: 11px; text-transform: uppercase; color: #7d8590; letter-spacing: 0.5px; }
        .stat .value { font-size: 22px; font-weight: 600; margin-top: 4px; }
        .delta-good { color: #56d364; font-size: 12px; }
        .delta-bad { color: #f78166; font-size: 12px; }
        code { background: #0d1117; padding: 1px 6px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>MCP Tool Retrieval — A/B Metrics</h1>
    <p class="muted">
        Total turns recorded: <strong>{{ $total }}</strong>.
        Modes: <code>vector</code> (RAG sobre embeddings de tools) vs <code>all</code> (todas las tools al LLM).
        <button id="reset-btn" onclick="resetMetrics()" style="margin-left: 12px; background: #3a1d1d; color: #f78166; border: 1px solid #5a2a2a; border-radius: 6px; padding: 4px 12px; font-size: 12px; cursor: pointer; font-family: inherit;">Reset stats</button>
    </p>
    <p class="muted" style="font-size: 12px;">
        Pricing per 1M tokens (USD):
        input <strong>${{ number_format($pricing['input_per_million'], 2) }}</strong> ·
        cached input <strong>${{ number_format($pricing['cached_input_per_million'], 2) }}</strong> ·
        output <strong>${{ number_format($pricing['output_per_million'], 2) }}</strong> ·
        embeddings <strong>${{ number_format($pricing['embedding_per_million'], 2) }}</strong>
    </p>

    <script>
        async function resetMetrics() {
            if (!confirm('Borrar todas las métricas registradas? No se puede deshacer.')) return;
            const btn = document.getElementById('reset-btn');
            btn.disabled = true;
            btn.textContent = 'Resetting…';
            try {
                const res = await fetch('/api/metrics', { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                alert(`Borrados ${data.deleted} registros.`);
                location.reload();
            } catch (e) {
                alert('Error: ' + e.message);
                btn.disabled = false;
                btn.textContent = 'Reset stats';
            }
        }
    </script>

    <h2>Aggregates by mode</h2>
    @php
        $vec = $aggregates['vector'] ?? null;
        $all = $aggregates['all']    ?? null;
        $delta = function ($a, $b) {
            if ($a === null || $b === null || $b === 0) return null;
            return round((($a - $b) / $b) * 100, 1);
        };
    @endphp

    <div class="stat-grid">
        <div class="panel">
            <h3 style="margin: 0;"><span class="badge badge-vector">vector</span></h3>
            @if ($vec)
                <div class="stat-grid" style="margin-top: 12px;">
                    <div class="stat"><div class="label">Turns</div><div class="value">{{ $vec['turns'] }}</div></div>
                    <div class="stat"><div class="label">Avg tools/turn</div><div class="value">{{ $vec['avg_tools'] }}</div></div>
                    <div class="stat"><div class="label">Avg schema chars</div><div class="value">{{ number_format($vec['avg_chars']) }}</div></div>
                    <div class="stat"><div class="label">Avg schema tok est</div><div class="value">{{ number_format($vec['avg_token_estimate']) }}</div></div>
                    <div class="stat"><div class="label">Avg latency (ms)</div><div class="value">{{ number_format($vec['avg_latency_ms']) }}</div></div>
                    <div class="stat"><div class="label">Avg input tokens</div><div class="value">{{ $vec['avg_prompt_tokens'] !== null ? number_format($vec['avg_prompt_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg output tokens</div><div class="value">{{ $vec['avg_completion_tokens'] !== null ? number_format($vec['avg_completion_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg cache read</div><div class="value">{{ $vec['avg_cache_read'] !== null ? number_format($vec['avg_cache_read']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg cache write</div><div class="value">{{ $vec['avg_cache_write'] !== null ? number_format($vec['avg_cache_write']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg reasoning</div><div class="value">{{ $vec['avg_reasoning'] !== null ? number_format($vec['avg_reasoning']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total input tokens</div><div class="value">{{ $vec['total_prompt_tokens'] !== null ? number_format($vec['total_prompt_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total output tokens</div><div class="value">{{ $vec['total_completion_tokens'] !== null ? number_format($vec['total_completion_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg emb tokens</div><div class="value">{{ $vec['avg_embedding_tokens'] !== null ? number_format($vec['avg_embedding_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total emb tokens</div><div class="value">{{ $vec['total_embedding_tokens'] !== null ? number_format($vec['total_embedding_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg cost / turn</div><div class="value">{{ $vec['avg_cost_usd'] !== null ? '$'.number_format($vec['avg_cost_usd'], 6) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg emb cost</div><div class="value">{{ $vec['avg_embedding_cost'] !== null ? '$'.number_format($vec['avg_embedding_cost'], 6) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total cost</div><div class="value">{{ $vec['total_cost_usd'] !== null ? '$'.number_format($vec['total_cost_usd'], 4) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total emb cost</div><div class="value">{{ $vec['total_embedding_cost'] !== null ? '$'.number_format($vec['total_embedding_cost'], 6) : '—' }}</div></div>
                </div>
            @else
                <p class="muted">No data yet. Run a chat with <code>mode=vector</code>.</p>
            @endif
        </div>
        <div class="panel">
            <h3 style="margin: 0;"><span class="badge badge-all">all</span></h3>
            @if ($all)
                <div class="stat-grid" style="margin-top: 12px;">
                    <div class="stat"><div class="label">Turns</div><div class="value">{{ $all['turns'] }}</div></div>
                    <div class="stat"><div class="label">Avg tools/turn</div><div class="value">{{ $all['avg_tools'] }}</div></div>
                    <div class="stat"><div class="label">Avg schema chars</div><div class="value">{{ number_format($all['avg_chars']) }}</div></div>
                    <div class="stat"><div class="label">Avg schema tok est</div><div class="value">{{ number_format($all['avg_token_estimate']) }}</div></div>
                    <div class="stat"><div class="label">Avg latency (ms)</div><div class="value">{{ number_format($all['avg_latency_ms']) }}</div></div>
                    <div class="stat"><div class="label">Avg input tokens</div><div class="value">{{ $all['avg_prompt_tokens'] !== null ? number_format($all['avg_prompt_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg output tokens</div><div class="value">{{ $all['avg_completion_tokens'] !== null ? number_format($all['avg_completion_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg cache read</div><div class="value">{{ $all['avg_cache_read'] !== null ? number_format($all['avg_cache_read']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg cache write</div><div class="value">{{ $all['avg_cache_write'] !== null ? number_format($all['avg_cache_write']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg reasoning</div><div class="value">{{ $all['avg_reasoning'] !== null ? number_format($all['avg_reasoning']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total input tokens</div><div class="value">{{ $all['total_prompt_tokens'] !== null ? number_format($all['total_prompt_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total output tokens</div><div class="value">{{ $all['total_completion_tokens'] !== null ? number_format($all['total_completion_tokens']) : '—' }}</div></div>
                    <div class="stat"><div class="label">Avg cost / turn</div><div class="value">{{ $all['avg_cost_usd'] !== null ? '$'.number_format($all['avg_cost_usd'], 6) : '—' }}</div></div>
                    <div class="stat"><div class="label">Total cost</div><div class="value">{{ $all['total_cost_usd'] !== null ? '$'.number_format($all['total_cost_usd'], 4) : '—' }}</div></div>
                </div>
            @else
                <p class="muted">No data yet. Run a chat with <code>mode=all</code>.</p>
            @endif
        </div>
    </div>

    @if ($vec && $all)
        <div class="panel" style="margin-top: 16px;">
            <h3 style="margin-top: 0;">vector vs all</h3>
            @php
                $tokenSavingsPct = $delta($vec['avg_token_estimate'], $all['avg_token_estimate']);
                $latencyDeltaPct = $delta($vec['avg_latency_ms'], $all['avg_latency_ms']);
                $promptSavingsPct = ($vec['avg_prompt_tokens'] !== null && $all['avg_prompt_tokens'] !== null)
                    ? $delta($vec['avg_prompt_tokens'], $all['avg_prompt_tokens'])
                    : null;
            @endphp
            <ul>
                <li>Schema token estimate: vector <strong>{{ number_format($vec['avg_token_estimate']) }}</strong> vs all <strong>{{ number_format($all['avg_token_estimate']) }}</strong>
                    @if ($tokenSavingsPct !== null)
                        <span class="{{ $tokenSavingsPct < 0 ? 'delta-good' : 'delta-bad' }}">({{ $tokenSavingsPct }}%)</span>
                    @endif
                </li>
                <li>Latency: vector <strong>{{ number_format($vec['avg_latency_ms']) }}ms</strong> vs all <strong>{{ number_format($all['avg_latency_ms']) }}ms</strong>
                    @if ($latencyDeltaPct !== null)
                        <span class="{{ $latencyDeltaPct < 0 ? 'delta-good' : 'delta-bad' }}">({{ $latencyDeltaPct }}%)</span>
                    @endif
                </li>
                @if ($promptSavingsPct !== null)
                    <li>Prompt tokens (real): vector <strong>{{ number_format($vec['avg_prompt_tokens']) }}</strong> vs all <strong>{{ number_format($all['avg_prompt_tokens']) }}</strong>
                        <span class="{{ $promptSavingsPct < 0 ? 'delta-good' : 'delta-bad' }}">({{ $promptSavingsPct }}%)</span>
                    </li>
                @endif
                @php
                    $costSavingsPct = ($vec['avg_cost_usd'] !== null && $all['avg_cost_usd'] !== null) ? $delta($vec['avg_cost_usd'], $all['avg_cost_usd']) : null;
                @endphp
                @if ($costSavingsPct !== null)
                    <li>Cost / turn: vector <strong>${{ number_format($vec['avg_cost_usd'], 6) }}</strong> vs all <strong>${{ number_format($all['avg_cost_usd'], 6) }}</strong>
                        <span class="{{ $costSavingsPct < 0 ? 'delta-good' : 'delta-bad' }}">({{ $costSavingsPct }}%)</span>
                    </li>
                @endif
            </ul>
        </div>
    @endif

    <h2>Recent turns</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>When</th>
                <th>Mode</th>
                <th>Tools</th>
                <th>Schema tok est</th>
                <th>Latency ms</th>
                <th>Input tok</th>
                <th>Output tok</th>
                <th>Cache read</th>
                <th>Cache write</th>
                <th>Reasoning</th>
                <th>Emb tok</th>
                <th>Cost USD</th>
                <th>Message</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($recent as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ $r->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td><span class="badge badge-{{ $r->mode }}">{{ $r->mode }}</span></td>
                    <td>{{ $r->tools_count }}</td>
                    <td>{{ number_format($r->tools_schema_token_estimate) }}</td>
                    <td>{{ number_format($r->latency_ms) }}</td>
                    <td>{{ $r->prompt_tokens !== null ? number_format($r->prompt_tokens) : '—' }}</td>
                    <td>{{ $r->completion_tokens !== null ? number_format($r->completion_tokens) : '—' }}</td>
                    <td>{{ $r->cache_read_input_tokens !== null ? number_format($r->cache_read_input_tokens) : '—' }}</td>
                    <td>{{ $r->cache_write_input_tokens !== null ? number_format($r->cache_write_input_tokens) : '—' }}</td>
                    <td>{{ $r->reasoning_tokens !== null ? number_format($r->reasoning_tokens) : '—' }}</td>
                    <td>{{ $r->embedding_tokens !== null ? number_format($r->embedding_tokens) : '—' }}</td>
                    <td>{{ $r->cost_usd !== null ? '$'.number_format($r->cost_usd, 6) : '—' }}</td>
                    <td style="font-size: 11px;">{{ $r->message_excerpt }}</td>
                </tr>
            @empty
                <tr><td colspan="14" class="muted">No turns recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
