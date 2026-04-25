# Polymarket WebSocket Tools — Reference for Implementation

Polymarket exposes four WebSocket channels. Two son relevantes para nuevas tools:
- **RTDS** — precios spot de crypto y acciones en tiempo real
- **Market Channel** — orderbook y trades del mercado de predicción en tiempo real

---

## 1. RTDS — Real-Time Data Socket

Precios reales del activo subyacente (ETH spot, AAPL, etc.), no del mercado de predicción.

**Endpoint:** `wss://ws-live-data.polymarket.com`  
**Auth:** No requerida para crypto y equity prices  
**Heartbeat:** Enviar `PING` cada 5 segundos

### Suscripción

```json
{ "action": "subscribe", "topic": "crypto_prices", "symbol": "ethusdt" }
{ "action": "subscribe", "topic": "crypto_prices_chainlink", "symbol": "eth/usd" }
{ "action": "subscribe", "topic": "equity_prices", "symbol": "aapl" }
```

### Canales disponibles

| Canal | Fuente | Formato símbolo | Ejemplos |
|---|---|---|---|
| `crypto_prices` | Binance | `{base}{quote}` lowercase | `ethusdt`, `btcusdt`, `solusdt` |
| `crypto_prices_chainlink` | Chainlink | `{base}/{quote}` lowercase | `eth/usd`, `btc/usd`, `sol/usd` |
| `equity_prices` | Pyth Network | ticker lowercase | `aapl`, `tsla`, `spy`, `gold`, `eurusd` |

### Mensaje de update

```json
{
  "topic": "crypto_prices",
  "type": "update",
  "timestamp": 1753314064237,
  "payload": {
    "symbol": "ethusdt",
    "value": 3456.78,
    "timestamp": 1753314064213
  }
}
```

Para equity, incluye campo adicional:
```json
{
  "topic": "equity_prices",
  "type": "update",
  "timestamp": 1711382400000,
  "payload": {
    "symbol": "aapl",
    "value": 198.45,
    "full_accuracy_value": "198.4523",
    "timestamp": 1711382400000,
    "is_carried_forward": false
  }
}
```

`is_carried_forward: true` cuando el mercado está cerrado y se repite el último precio conocido.

### Snapshot inicial (al suscribirse)

Para equity, el servidor envía un snapshot histórico reciente antes de los updates:
```json
{
  "topic": "equity_prices",
  "type": "subscribe",
  "payload": {
    "symbol": "aapl",
    "data": [
      { "timestamp": 1711382280000, "value": 198.30 },
      { "timestamp": 1711382340000, "value": 198.41 }
    ]
  }
}
```

### Desuscripción

```json
{ "action": "unsubscribe", "topic": "crypto_prices", "symbol": "ethusdt" }
```

---

## 2. Market Channel — Orderbook & Trades en Tiempo Real

Precios YES/NO de los tokens de predicción. Requiere `token_id` de cada outcome.

**Endpoint:** `wss://ws-subscriptions-clob.polymarket.com/ws/market`  
**Auth:** No requerida  
**Heartbeat:** Enviar `PING` cada 10 segundos

### Suscripción

```json
{
  "assets_ids": ["<token_id_yes>", "<token_id_no>"],
  "type": "market",
  "custom_feature_enabled": true
}
```

`custom_feature_enabled: true` activa: `best_bid_ask`, `new_market`, `market_resolved`.

Los `token_ids` se obtienen de `search_markets` o `search_events`.

### Tipos de mensaje

#### `book` — Snapshot del orderbook
Emitido al suscribirse y después de cada trade que afecte el libro.
```json
{
  "event_type": "book",
  "asset_id": "<token_id>",
  "market": "<condition_id>",
  "bids": [{ "price": "0.62", "size": "150.0" }],
  "asks": [{ "price": "0.64", "size": "200.0" }],
  "timestamp": "1711382400000",
  "hash": "..."
}
```

#### `price_change` — Orden colocada o cancelada
```json
{
  "event_type": "price_change",
  "market": "<condition_id>",
  "timestamp": "1711382400000",
  "price_changes": [
    {
      "asset_id": "<token_id>",
      "price": "0.63",
      "size": "100.0",
      "side": "BUY",
      "hash": "...",
      "best_bid": "0.62",
      "best_ask": "0.64"
    }
  ]
}
```
`size: "0"` indica que ese nivel de precio fue eliminado del libro.

#### `last_trade_price` — Trade ejecutado
```json
{
  "event_type": "last_trade_price",
  "asset_id": "<token_id>",
  "market": "<condition_id>",
  "price": "0.635",
  "side": "BUY",
  "size": "50.0",
  "fee_rate_bps": "100",
  "timestamp": "1711382400000"
}
```

#### `best_bid_ask` — Mejor precio actualizado *(requiere custom_feature_enabled)*
```json
{
  "event_type": "best_bid_ask",
  "market": "<condition_id>",
  "asset_id": "<token_id>",
  "best_bid": "0.62",
  "best_ask": "0.64",
  "spread": "0.02",
  "timestamp": "1711382400000"
}
```

#### `tick_size_change` — Cambio de tick mínimo
Se dispara cuando el precio supera 0.96 o cae por debajo de 0.04.
```json
{
  "event_type": "tick_size_change",
  "asset_id": "<token_id>",
  "market": "<condition_id>",
  "old_tick_size": "0.01",
  "new_tick_size": "0.001",
  "timestamp": "1711382400000"
}
```

#### `market_resolved` — Mercado resuelto *(requiere custom_feature_enabled)*
```json
{
  "event_type": "market_resolved",
  "market": "<condition_id>",
  "winning_asset_id": "<token_id>",
  "winning_outcome": "Yes"
}
```

---

## 3. Otros canales (no prioritarios)

### User Channel
**Endpoint:** `wss://ws-subscriptions-clob.polymarket.com/ws/user`  
**Auth:** Requerida (L2 CLOB auth con wallet)  
Actualiza en tiempo real las órdenes y trades del usuario.

### Sports Channel
**Endpoint:** `wss://sports-api.polymarket.com/ws`  
**Auth:** No requerida  
Marcadores y estado de partidos en vivo.

---

## 4. Guía para implementar los tools

### Tool A: `GetLivePriceTool` (RTDS)

**Propósito:** Precio spot actual de un crypto o acción.  
**Implementación sugerida:** Como el AI SDK no soporta WebSockets nativamente, conectar, recibir el primer `update` y cerrar.

```php
// Pseudocódigo
$ws = new WebSocket('wss://ws-live-data.polymarket.com');
$ws->send(json_encode(['action' => 'subscribe', 'topic' => 'crypto_prices', 'symbol' => 'ethusdt']));
$msg = $ws->receiveUntil(fn($m) => $m['type'] === 'update'); // primer update
$ws->close();
return $msg['payload']['value']; // precio spot
```

**Parámetros del tool:**
- `symbol` (string): símbolo a consultar (`ethusdt`, `eth/usd`, `aapl`, etc.)
- `source` (enum): `binance` | `chainlink` | `equity` — determina el canal

**Alternativa REST:** El CLOB API expone `/prices` y `/last-trade-price` vía HTTP para one-shot queries sin mantener WebSocket.

### Tool B: `WatchMarketTool` (Market Channel)

**Propósito:** Snapshot actual de best bid/ask de un mercado de predicción.  
**Implementación sugerida:** Conectar, esperar el `book` inicial + primer `best_bid_ask`, cerrar.

**Parámetros del tool:**
- `token_id` (string): token ID del outcome a monitorear (de `search_markets` o `search_events`)

---

## 5. Librerías PHP para WebSocket cliente

- [`ratchet/pawl`](https://github.com/ratchetphp/Pawl) — cliente async con ReactPHP
- [`textalk/websocket`](https://github.com/Textalk/websocket-php) — cliente síncrono, más simple para one-shot queries
- [`amphp/websocket-client`](https://github.com/amphp/websocket-client) — async con Amp

Para tools síncronas (que devuelven un resultado inmediato) `textalk/websocket` es la opción más simple. Para streaming continuo, `ratchet/pawl`.
