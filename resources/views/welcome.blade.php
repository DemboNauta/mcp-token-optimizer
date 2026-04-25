<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Polymarket Chat</title>
    <script src="https://cdn.jsdelivr.net/npm/marked@12/marked.min.js"></script>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --bg: hsl(224 71.4% 4.1%);
            --card: hsl(220 14% 8%);
            --card-hover: hsl(220 14% 10%);
            --border: hsl(215 27.9% 16.9%);
            --input: hsl(215 27.9% 13%);
            --fg: hsl(210 20% 98%);
            --muted: hsl(217.9 10.6% 64.9%);
            --primary-fg: hsl(220.9 39.3% 11%);
            --accent: hsl(215 27.9% 16.9%);
            --green: hsl(142 71% 45%);
            --yellow: hsl(48 96% 53%);
            --blue: hsl(217 91% 60%);
            --radius: 0.5rem;
            --font: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --mono: 'SF Mono', 'Fira Code', monospace;
        }

        html,
        body {
            height: 100%;
            background: var(--bg);
            color: var(--fg);
            font-family: var(--font);
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .layout {
            display: flex;
            flex-direction: column;
            height: 100vh;
            max-width: 760px;
            margin: 0 auto;
            padding: 0 16px;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 20px 0 16px;
            border-bottom: 1px solid var(--border);
        }

        .header-icon {
            width: 32px;
            height: 32px;
            background: var(--fg);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .header-title {
            font-size: 15px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .header-badge {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            color: var(--muted);
            border: 1px solid var(--border);
            border-radius: 9999px;
            padding: 3px 10px;
        }

        .badge-dot {
            width: 6px;
            height: 6px;
            background: var(--green);
            border-radius: 50%;
        }

        /* Messages */
        .messages {
            flex: 1;
            overflow-y: auto;
            padding: 24px 0 8px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            scrollbar-width: thin;
            scrollbar-color: var(--border) transparent;
        }

        .messages::-webkit-scrollbar {
            width: 4px;
        }

        .messages::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 4px;
        }

        /* Empty state */
        .empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            color: var(--muted);
            padding-bottom: 40px;
        }

        .empty-icon {
            width: 48px;
            height: 48px;
            border: 1px solid var(--border);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .empty-state p {
            font-size: 13px;
        }

        .suggestions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-top: 4px;
        }

        .suggestion-btn {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--muted);
            font-size: 12px;
            padding: 6px 12px;
            cursor: pointer;
            transition: all 0.15s;
            font-family: var(--font);
        }

        .suggestion-btn:hover {
            background: var(--card-hover);
            color: var(--fg);
            border-color: hsl(215 27.9% 24%);
        }

        /* Message row */
        .message-row {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            animation: fadeIn 0.18s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-row.user {
            flex-direction: row-reverse;
        }

        .avatar {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 1px solid var(--border);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 600;
        }

        .avatar.ai {
            background: var(--fg);
            color: var(--primary-fg);
        }

        .avatar.user {
            background: var(--accent);
            color: var(--muted);
        }

        .bubble {
            max-width: 78%;
            padding: 10px 14px;
            border-radius: var(--radius);
            font-size: 13.5px;
            line-height: 1.65;
            border: 1px solid var(--border);
            word-break: break-word;
        }

        .bubble.ai {
            background: hsl(220 14% 11%);
        }

        .bubble.user {
            background: hsl(215 27.9% 18%);
            white-space: pre-wrap;
        }

        /* Markdown rendering inside AI bubbles */
        .bubble.ai p {
            margin: 0 0 0.6em;
        }

        .bubble.ai p:last-child {
            margin-bottom: 0;
        }

        .bubble.ai strong {
            font-weight: 600;
            color: var(--fg);
        }

        .bubble.ai em {
            font-style: italic;
        }

        .bubble.ai h1,
        .bubble.ai h2,
        .bubble.ai h3,
        .bubble.ai h4 {
            font-weight: 600;
            margin: 0.8em 0 0.3em;
            line-height: 1.3;
        }

        .bubble.ai h1 {
            font-size: 1.15em;
        }

        .bubble.ai h2 {
            font-size: 1.05em;
        }

        .bubble.ai h3,
        .bubble.ai h4 {
            font-size: 1em;
        }

        .bubble.ai ul,
        .bubble.ai ol {
            margin: 0.4em 0 0.6em 1.4em;
            padding: 0;
        }

        .bubble.ai li {
            margin-bottom: 0.2em;
        }

        .bubble.ai code {
            font-family: var(--mono);
            font-size: 12px;
            background: hsl(215 27.9% 7%);
            border: 1px solid var(--border);
            border-radius: 3px;
            padding: 1px 5px;
        }

        .bubble.ai pre {
            background: hsl(215 27.9% 7%);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 12px;
            overflow-x: auto;
            margin: 0.5em 0;
        }

        .bubble.ai pre code {
            background: none;
            border: none;
            padding: 0;
            font-size: 12px;
        }

        .bubble.ai blockquote {
            border-left: 3px solid var(--border);
            padding-left: 10px;
            color: var(--muted);
            margin: 0.5em 0;
        }

        .bubble.ai hr {
            border: none;
            border-top: 1px solid var(--border);
            margin: 0.6em 0;
        }

        .bubble.ai a {
            color: var(--blue);
            text-decoration: none;
        }

        .bubble.ai a:hover {
            text-decoration: underline;
        }

        .bubble.ai table {
            border-collapse: collapse;
            width: 100%;
            margin: 0.5em 0;
            font-size: 12px;
        }

        .bubble.ai th,
        .bubble.ai td {
            border: 1px solid var(--border);
            padding: 5px 8px;
            text-align: left;
        }

        .bubble.ai th {
            background: hsl(220 14% 7%);
            font-weight: 600;
        }

        /* Tool call card */
        .tool-row {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            animation: fadeIn 0.18s ease;
        }

        .tool-spacer {
            width: 28px;
            flex-shrink: 0;
        }

        .tool-card {
            display: flex;
            flex-direction: column;
            background: hsl(220 14% 7%);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 7px 12px;
            font-size: 12px;
            color: var(--muted);
            max-width: 78%;
        }

        .tool-card.running {
            border-color: hsl(217 91% 40%);
        }

        .tool-card.done {
            border-color: hsl(215 27.9% 22%);
            cursor: pointer;
        }

        .tool-card.done:hover {
            background: hsl(220 14% 9%);
        }

        .tool-card.error {
            border-color: hsl(0 72% 40%);
            cursor: pointer;
        }

        .tool-card.error:hover {
            background: hsl(220 14% 9%);
        }

        .tool-card-header {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tool-icon {
            font-size: 13px;
            flex-shrink: 0;
        }

        .tool-name {
            font-family: var(--mono);
            font-size: 11px;
            color: var(--blue);
        }

        .tool-meta {
            color: hsl(217.9 10.6% 50%);
            font-size: 11px;
        }

        .tool-status {
            margin-left: auto;
            flex-shrink: 0;
        }

        .tool-chevron {
            flex-shrink: 0;
            font-size: 10px;
            color: hsl(217.9 10.6% 40%);
            display: none;
            margin-left: 6px;
            transition: transform 0.2s ease;
            user-select: none;
        }

        .tool-card.done .tool-chevron,
        .tool-card.error .tool-chevron {
            display: inline;
        }

        .tool-chevron.open {
            transform: rotate(180deg);
        }

        .tool-card-body {
            display: none;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--border);
            max-height: 300px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--border) transparent;
        }

        .tool-card-body.open {
            display: block;
        }

        .tool-card-body::-webkit-scrollbar {
            width: 3px;
        }

        .tool-card-body::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 3px;
        }

        .tool-result-pre {
            font-family: var(--mono);
            font-size: 11px;
            color: hsl(217.9 10.6% 55%);
            white-space: pre-wrap;
            word-break: break-all;
            line-height: 1.55;
        }

        .spinner {
            width: 12px;
            height: 12px;
            border: 1.5px solid hsl(217 91% 60% / 30%);
            border-top-color: var(--blue);
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .tool-check {
            color: var(--green);
            font-size: 11px;
        }

        .tool-x {
            color: hsl(0 72% 60%);
            font-size: 11px;
        }

        /* Typing dots */
        .typing-dots {
            display: flex;
            gap: 4px;
            padding: 2px 0;
        }

        .typing-dots span {
            width: 5px;
            height: 5px;
            background: var(--muted);
            border-radius: 50%;
            animation: bounce 1.2s infinite;
        }

        .typing-dots span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-dots span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes bounce {

            0%,
            60%,
            100% {
                transform: translateY(0);
            }

            30% {
                transform: translateY(-5px);
            }
        }

        /* Input area */
        .input-area {
            padding: 12px 0 20px;
            border-top: 1px solid var(--border);
        }

        .input-wrapper {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            background: var(--input);
            border: 1px solid var(--border);
            border-radius: calc(var(--radius) + 2px);
            padding: 8px 8px 8px 14px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .input-wrapper:focus-within {
            border-color: hsl(215 27.9% 28%);
            box-shadow: 0 0 0 2px hsl(215 27.9% 16.9% / 50%);
        }

        textarea {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            color: var(--fg);
            font-family: var(--font);
            font-size: 13.5px;
            line-height: 1.5;
            resize: none;
            max-height: 120px;
            min-height: 22px;
            overflow-y: auto;
        }

        textarea::placeholder {
            color: var(--muted);
        }

        .send-btn {
            width: 32px;
            height: 32px;
            background: var(--fg);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: opacity 0.15s, transform 0.1s;
        }

        .send-btn:hover {
            opacity: 0.85;
        }

        .send-btn:active {
            transform: scale(0.95);
        }

        .send-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .input-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 2px 0;
        }

        .conv-id {
            font-size: 11px;
            color: var(--muted);
            font-family: var(--mono);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 340px;
        }

        .new-chat-btn {
            background: transparent;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--muted);
            font-size: 11px;
            padding: 3px 10px;
            cursor: pointer;
            font-family: var(--font);
            transition: all 0.15s;
        }

        .new-chat-btn:hover {
            background: var(--card);
            color: var(--fg);
        }

        /* Follow-up suggestions */
        .followup-row {
            display: flex;
            gap: 8px;
            padding: 4px 0 0 38px;
            flex-wrap: wrap;
            animation: fadeIn 0.2s ease;
        }

        .followup-btn {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--muted);
            font-size: 12px;
            padding: 6px 12px;
            cursor: pointer;
            transition: all 0.15s;
            font-family: var(--font);
            text-align: left;
            line-height: 1.4;
        }

        .followup-btn:hover {
            background: var(--card-hover);
            color: var(--fg);
            border-color: hsl(215 27.9% 24%);
        }

        /* Mode toggle */
        .mode-toggle {
            display: inline-flex;
            border: 1px solid var(--border);
            border-radius: 9999px;
            padding: 2px;
            background: var(--card);
        }

        .mode-toggle button {
            background: transparent;
            border: none;
            color: var(--muted);
            font-size: 11px;
            padding: 3px 10px;
            border-radius: 9999px;
            cursor: pointer;
            font-family: var(--font);
            transition: all 0.15s;
        }

        .mode-toggle button.active {
            background: var(--fg);
            color: var(--primary-fg);
            font-weight: 600;
        }

        .mode-toggle button:hover:not(.active) {
            color: var(--fg);
        }

        .metrics-link {
            font-size: 11px;
            color: var(--muted);
            text-decoration: none;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 3px 10px;
            transition: all 0.15s;
        }

        .metrics-link:hover {
            background: var(--card);
            color: var(--fg);
        }

        .turn-meta {
            font-size: 10px;
            color: hsl(217.9 10.6% 50%);
            padding: 2px 0 0 38px;
            font-family: var(--mono);
        }
    </style>
</head>

<body>
    <div class="layout">

        <header class="header">
            <div class="header-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="hsl(220.9 39.3% 11%)"
                    stroke-width="2.5">
                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17" />
                    <polyline points="16 7 22 7 22 13" />
                </svg>
            </div>
            <span class="header-title">Polymarket Chat</span>
            <div class="header-badge">
                <span class="badge-dot"></span>
                grok-4-1-fast-non-reasoning
            </div>
        </header>

        <div class="messages" id="messages">
            <div class="empty-state" id="empty-state">
                <div class="empty-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l4 2" />
                    </svg>
                </div>
                <p>Ask about prediction markets</p>
                <div class="suggestions">
                    <button class="suggestion-btn" onclick="fillSuggestion(this)">Top crypto markets by volume</button>
                    <button class="suggestion-btn" onclick="fillSuggestion(this)">Find arbitrage edges</button>
                    <button class="suggestion-btn" onclick="fillSuggestion(this)">Momentum signals today</button>
                    <button class="suggestion-btn" onclick="fillSuggestion(this)">Bitcoin order book</button>
                </div>
            </div>
        </div>

        <div class="input-area">
            <div class="input-wrapper">
                <textarea id="input" placeholder="Ask about markets, prices, edges…" rows="1"
                    onkeydown="handleKey(event)" oninput="autoResize(this)"></textarea>
                <button class="send-btn" id="send-btn" onclick="sendMessage()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="hsl(220.9 39.3% 11%)"
                        stroke-width="2.5">
                        <line x1="22" y1="2" x2="11" y2="13" />
                        <polygon points="22 2 15 22 11 13 2 9 22 2" />
                    </svg>
                </button>
            </div>
            <div class="input-meta">
                <span class="conv-id" id="conv-id">No active conversation</span>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <div class="mode-toggle" id="mode-toggle"
                        title="vector = top-K tools by embedding similarity. all = pass every tool to the LLM.">
                        <button data-mode="vector" class="active" onclick="setMode('vector')">vector</button>
                        <button data-mode="all" onclick="setMode('all')">all tools</button>
                    </div>
                    <a href="/metrics" target="_blank" class="metrics-link">metrics ↗</a>
                    <button class="new-chat-btn" onclick="newChat()">New chat</button>
                </div>
            </div>
        </div>

    </div>

    <script>
        // Configure marked for safe, compact output
        marked.use({
            breaks: true,          // single newline → <br>
            gfm: true,
            mangle: false,
            headerIds: false,
        });

        let conversationId = null;
        let loading = false;
        let chatMode = 'vector';

        function setMode(mode) {
            chatMode = mode;
            document.querySelectorAll('#mode-toggle button').forEach(b => {
                b.classList.toggle('active', b.dataset.mode === mode);
            });
        }

        const messagesEl = document.getElementById('messages');
        const inputEl = document.getElementById('input');
        const sendBtn = document.getElementById('send-btn');
        const convIdEl = document.getElementById('conv-id');
        const emptyState = document.getElementById('empty-state');

        // ── Tool metadata ────────────────────────────────────────────
        const TOOL_META = {
            search_markets: { icon: '🔍', label: 'search_markets' },
            get_market_price: { icon: '💰', label: 'get_market_price' },
            get_orderbook: { icon: '📊', label: 'get_orderbook' },
            get_momentum: { icon: '⚡', label: 'get_momentum' },
            find_edges: { icon: '🎯', label: 'find_edges' },
        };

        // ── Helpers ──────────────────────────────────────────────────
        function autoResize(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 120) + 'px';
        }

        function handleKey(e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
        }

        function fillSuggestion(btn) {
            inputEl.value = btn.textContent;
            autoResize(inputEl);
            inputEl.focus();
        }

        function newChat() {
            conversationId = null;
            convIdEl.textContent = 'No active conversation';
            messagesEl.querySelectorAll('.message-row, .tool-row, .followup-row').forEach(el => el.remove());
            emptyState.style.display = '';
        }

        // ── Follow-up suggestions ─────────────────────────────────────
        function removeFollowUps() {
            messagesEl.querySelectorAll('.followup-row').forEach(el => el.remove());
        }

        function appendFollowUps(questions) {
            removeFollowUps();
            const row = document.createElement('div');
            row.className = 'followup-row';
            questions.forEach(q => {
                const btn = document.createElement('button');
                btn.className = 'followup-btn';
                btn.textContent = q;
                btn.onclick = () => {
                    inputEl.value = q;
                    autoResize(inputEl);
                    sendMessage();
                };
                row.appendChild(btn);
            });
            messagesEl.appendChild(row);
            scrollBottom();
        }

        function hideEmpty() { emptyState.style.display = 'none'; }

        function renderTurnMeta(mode, tools) {
            hideEmpty();
            const row = document.createElement('div');
            row.className = 'turn-meta';
            const list = tools.length > 6 ? tools.slice(0, 6).join(', ') + `, +${tools.length - 6} more` : tools.join(', ');
            row.textContent = `mode=${mode} · ${tools.length} tool(s): ${list}`;
            messagesEl.appendChild(row);
            scrollBottom();
        }

        const PRICING = { inputPerMillion: 0.20, cachedPerMillion: 0.05, outputPerMillion: 0.50, embeddingPerMillion: 0.02 };

        function computeCost(usage) {
            if (!usage) return null;
            const prompt = usage.prompt_tokens ?? 0;
            const completion = usage.completion_tokens ?? 0;
            const cacheRead = usage.cache_read_input_tokens ?? 0;
            const billableInput = Math.max(0, prompt - cacheRead);
            
            let embeddingCost = 0;
            if (chatMode === 'vector' && usage.embedding_tokens != null) {
                embeddingCost = (usage.embedding_tokens * PRICING.embeddingPerMillion) / 1_000_000;
            }
            
            return ((billableInput * PRICING.inputPerMillion + cacheRead * PRICING.cachedPerMillion + completion * PRICING.outputPerMillion) / 1_000_000) + embeddingCost;
        }

        function renderUsage(usage, latencyMs) {
            if (!usage) return;
            const row = document.createElement('div');
            row.className = 'turn-meta';
            const parts = [
                `input: ${(usage.prompt_tokens ?? 0).toLocaleString()}`,
                `output: ${(usage.completion_tokens ?? 0).toLocaleString()}`,
                `cache read: ${(usage.cache_read_input_tokens ?? 0).toLocaleString()}`,
                `cache write: ${(usage.cache_write_input_tokens ?? 0).toLocaleString()}`,
            ];
            if (usage.reasoning_tokens) {
                parts.push(`reasoning: ${usage.reasoning_tokens.toLocaleString()}`);
            }
            const cost = computeCost(usage);
            if (cost !== null) {
                parts.push(`$${cost.toFixed(6)}`);
            }
            if (latencyMs) {
                parts.push(`${latencyMs}ms`);
            }
            row.textContent = '↳ ' + parts.join(' · ');
            messagesEl.appendChild(row);
            scrollBottom();
        }

        function scrollBottom() { messagesEl.scrollTop = messagesEl.scrollHeight; }

        // ── Message bubble ───────────────────────────────────────────
        function appendMessage(role, text) {
            hideEmpty();
            const row = document.createElement('div');
            row.className = `message-row ${role}`;

            const avatar = document.createElement('div');
            avatar.className = `avatar ${role}`;
            avatar.textContent = role === 'ai' ? 'PM' : 'You';

            const bubble = document.createElement('div');
            bubble.className = `bubble ${role}`;
            if (role === 'ai' && text) {
                bubble.innerHTML = marked.parse(text);
            } else {
                bubble.textContent = text;
            }

            row.appendChild(avatar);
            row.appendChild(bubble);
            messagesEl.appendChild(row);
            scrollBottom();
            return bubble;
        }

        // ── Typing indicator ─────────────────────────────────────────
        function appendTyping() {
            hideEmpty();
            const row = document.createElement('div');
            row.className = 'message-row ai';
            row.id = 'typing-row';

            const avatar = document.createElement('div');
            avatar.className = 'avatar ai';
            avatar.textContent = 'PM';

            const bubble = document.createElement('div');
            bubble.className = 'bubble ai';
            bubble.innerHTML = '<div class="typing-dots"><span></span><span></span><span></span></div>';

            row.appendChild(avatar);
            row.appendChild(bubble);
            messagesEl.appendChild(row);
            scrollBottom();
        }

        function removeTyping() {
            document.getElementById('typing-row')?.remove();
        }

        // ── Tool call card ───────────────────────────────────────────
        const activeToolCards = {};

        function appendToolCard(id, name, label, args) {
            hideEmpty();
            const meta = TOOL_META[name] ?? { icon: '⚙️', label: name };

            const argsStr = Object.entries(args || {})
                .filter(([, v]) => v !== undefined && v !== '' && v !== 0)
                .map(([k, v]) => `${k}: ${v}`)
                .join(' · ');

            const row = document.createElement('div');
            row.className = 'tool-row';

            const spacer = document.createElement('div');
            spacer.className = 'tool-spacer';

            const card = document.createElement('div');
            card.className = 'tool-card running';

            card.innerHTML = `
            <div class="tool-card-header">
                <span class="tool-icon">${meta.icon}</span>
                <span class="tool-name">${meta.label}</span>
                ${argsStr ? `<span class="tool-meta">${argsStr}</span>` : ''}
                <span class="tool-status"><div class="spinner"></div></span>
                <span class="tool-chevron">▾</span>
            </div>
            <div class="tool-card-body"></div>
        `;

            card.addEventListener('click', () => {
                if (!card.classList.contains('done') && !card.classList.contains('error')) return;
                const body = card.querySelector('.tool-card-body');
                const chevron = card.querySelector('.tool-chevron');
                const isOpen = body.classList.toggle('open');
                chevron.classList.toggle('open', isOpen);
                scrollBottom();
            });

            row.appendChild(spacer);
            row.appendChild(card);
            messagesEl.appendChild(row);
            scrollBottom();

            activeToolCards[id] = card;
            return card;
        }

        function resolveToolCard(data) {
            const card = activeToolCards[data.id];
            if (!card) return;

            const isError = data.error === true;
            card.className = `tool-card ${isError ? 'error' : 'done'}`;

            const statusEl = card.querySelector('.tool-status');
            if (isError) {
                statusEl.innerHTML = '<span class="tool-x">✕</span>';
            } else {
                const detail = data.count != null ? `${data.count} results`
                    : data.signals != null ? `${data.signals} signals`
                        : data.edges != null ? `${data.edges} edges`
                            : data.levels != null ? `${data.levels} levels`
                                : '✓';
                statusEl.innerHTML = `<span class="tool-check">${detail}</span>`;
            }

            // Populate accordion body with the tool result
            if (data.result !== undefined && data.result !== null) {
                const body = card.querySelector('.tool-card-body');
                const formatted = typeof data.result === 'string'
                    ? data.result
                    : JSON.stringify(data.result, null, 2);
                const pre = document.createElement('pre');
                pre.className = 'tool-result-pre';
                pre.textContent = formatted;
                body.appendChild(pre);
            }

            delete activeToolCards[data.id];
            scrollBottom();
        }

        // ── Send ─────────────────────────────────────────────────────
        async function sendMessage() {
            const message = inputEl.value.trim();
            if (!message || loading) return;

            loading = true;
            sendBtn.disabled = true;
            inputEl.value = '';
            inputEl.style.height = 'auto';

            removeFollowUps();
            appendMessage('user', message);
            appendTyping();

            const body = { message, mode: chatMode };
            if (conversationId) body.conversation_id = conversationId;

            try {
                const res = await fetch('/api/chat/stream', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'text/event-stream' },
                    body: JSON.stringify(body),
                });

                if (!res.ok) {
                    removeTyping();
                    const err = await res.json().catch(() => ({}));
                    appendMessage('ai', '⚠️ ' + (err.message ?? `Server error ${res.status}`));
                    return;
                }

                const reader = res.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';
                let aiBubble = null;
                let aiRawText = '';   // accumulated plain text for MD re-render

                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;

                    buffer += decoder.decode(value, { stream: true });
                    const lines = buffer.split('\n');
                    buffer = lines.pop(); // keep incomplete line

                    let currentEvent = null;
                    for (const line of lines) {
                        if (line.startsWith('event: ')) {
                            currentEvent = line.slice(7).trim();
                        } else if (line.startsWith('data: ') && currentEvent) {
                            const data = JSON.parse(line.slice(6));

                            if (currentEvent === 'start') {
                                conversationId = data.conversation_id;
                                convIdEl.textContent = conversationId;
                                renderTurnMeta(data.mode, data.tools || []);
                            }
                            else if (currentEvent === 'text') {
                                if (!aiBubble) {
                                    removeTyping();
                                    aiBubble = appendMessage('ai', '');
                                    aiRawText = '';
                                }
                                aiRawText += data.chunk;
                                aiBubble.innerHTML = marked.parse(aiRawText);
                                scrollBottom();
                            }
                            else if (currentEvent === 'tool_start') {
                                removeTyping();
                                appendToolCard(data.id, data.name, data.label, data.args);
                                appendTyping();
                            }
                            else if (currentEvent === 'tool_end') {
                                resolveToolCard(data);
                            }
                            else if (currentEvent === 'usage') {
                                renderUsage(data.usage, data.latency_ms);
                            }
                            else if (currentEvent === 'done') {
                                removeTyping();
                            }
                            else if (currentEvent === 'suggestions') {
                                if (Array.isArray(data.questions) && data.questions.length >= 2) {
                                    appendFollowUps(data.questions.slice(0, 2));
                                }
                            }

                            currentEvent = null;
                        }
                    }
                }

            } catch (e) {
                removeTyping();
                appendMessage('ai', '⚠️ Could not reach the server.');
            } finally {
                loading = false;
                sendBtn.disabled = false;
                inputEl.focus();
            }
        }
    </script>
</body>

</html>