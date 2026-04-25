# Polymarket MCP Server

MCP server built with Laravel that exposes [Polymarket](https://polymarket.com) prediction market data as tools for LLMs. Connect any MCP-compatible AI client to query live market prices, detect arbitrage, and scan for momentum signals.

## Tools

| Tool | Description |
|---|---|
| `search-markets-tool` | Search active markets by keyword, category, or minimum volume |
| `get-market-price-tool` | Real-time YES/NO prices — midpoint, bid, ask, spread |
| `get-orderbook-tool` | Full order book depth for a token |
| `find-edges-tool` | Arbitrage scanner: detects UNDERPRICED, OVERPRICED, and WIDE_SPREAD opportunities (fees included) |
| `get-momentum-tool` | Volume surge and directional signal scanner ranked by composite score |

## Requirements

- PHP 8.2+
- Composer

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

## Run

```bash
php artisan serve --port=8001
```

MCP endpoint: `http://localhost:8001/mcp`

## Connect to Claude Desktop

Add to your `claude_desktop_config.json`:

```json
{
  "mcpServers": {
    "polymarket": {
      "url": "http://localhost:8001/mcp"
    }
  }
}
```

Then ask Claude things like:
- *"Are there any markets about TSMC?"*
- *"What's the current price on the Bitcoin ETF market?"*
- *"Find arbitrage opportunities on Polymarket"*
- *"Which prediction markets are surging in volume right now?"*

## Data sources

All data is live and read-only — no API key required.

- **Gamma API** (`gamma-api.polymarket.com`) — market metadata, search, volumes
- **CLOB API** (`clob.polymarket.com`) — real-time prices and order books

## License

MIT
