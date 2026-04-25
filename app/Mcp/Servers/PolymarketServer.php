<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ConvertCurrencyTool;
use App\Mcp\Tools\Fake\GeocodeAddressTool;
use App\Mcp\Tools\Fake\GetAirQualityTool;
use App\Mcp\Tools\Fake\GetBinancePriceTool;
use App\Mcp\Tools\Fake\GetCoinbasePriceTool;
use App\Mcp\Tools\Fake\GetCurrencyExchangeRateTool;
use App\Mcp\Tools\Fake\GetEarningsCalendarTool;
use App\Mcp\Tools\Fake\GetFlightStatusTool;
use App\Mcp\Tools\Fake\GetForecastTool;
use App\Mcp\Tools\Fake\GetHolidaysTool;
use App\Mcp\Tools\Fake\GetKrakenPriceTool;
use App\Mcp\Tools\Fake\GetMatchScheduleTool;
use App\Mcp\Tools\Fake\GetMoonPhaseTool;
use App\Mcp\Tools\Fake\GetNewsHeadlinesTool;
use App\Mcp\Tools\Fake\GetNewsSentimentTool;
use App\Mcp\Tools\Fake\GetSportsScoreTool;
use App\Mcp\Tools\Fake\GetStockHistoryTool;
use App\Mcp\Tools\Fake\GetStockQuoteTool;
use App\Mcp\Tools\Fake\GetSunsetTool;
use App\Mcp\Tools\Fake\GetTeamStatsTool;
use App\Mcp\Tools\Fake\GetTimezoneTool;
use App\Mcp\Tools\Fake\GetWeatherTool;
use App\Mcp\Tools\Fake\GetWikipediaSummaryTool;
use App\Mcp\Tools\Fake\ReverseGeocodeTool;
use App\Mcp\Tools\Fake\SearchHotelsTool;
use App\Mcp\Tools\Fake\SearchNewsTool;
use App\Mcp\Tools\Fake\TranslateTextTool;
use App\Mcp\Tools\FindEdgesTool;
use App\Mcp\Tools\GetLivePriceTool;
use App\Mcp\Tools\GetMarketPriceTool;
use App\Mcp\Tools\GetMomentumTool;
use App\Mcp\Tools\GetOrderbookTool;
use App\Mcp\Tools\SearchEventsTool;
use App\Mcp\Tools\SearchMarketsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Polymarket MCP Server')]
#[Version('1.0.0')]
#[Instructions(
    'Access live Polymarket prediction market data. '.
    'Use search_markets to find individual binary (YES/NO) markets by keyword. '.
    'Use search_events to find grouped multi-outcome markets like "What price will ETH hit?" or election candidate series — these are events containing multiple child markets. PREFER search_events for crypto price targets, elections, and any question with multiple possible outcomes. '.
    'Use get_market_price to get current YES/NO prices for a token. '.
    'Use get_orderbook to inspect full order book depth. '.
    'Use find_edges to detect arbitrage opportunities (underpriced/overpriced markets). '.
    'Use get_momentum to find markets with unusual volume or strong directional signals. '.
    'Use get_live_price to get the real-time spot price of a crypto (ethusdt, btcusdt) or stock/ETF/commodity (aapl, tsla, gold) from Binance or Yahoo Finance. '.
    'All data is live from Polymarket APIs. Prices are probabilities between 0 and 1.'
)]
class PolymarketServer extends Server
{
    protected array $tools = [
        // Real Polymarket tools
        SearchMarketsTool::class,
        SearchEventsTool::class,
        GetMarketPriceTool::class,
        GetOrderbookTool::class,
        FindEdgesTool::class,
        GetMomentumTool::class,
        ConvertCurrencyTool::class,
        GetLivePriceTool::class,

        // Fake catalog inflators (used to make tool retrieval comparison meaningful)
        GetWeatherTool::class,
        GetForecastTool::class,
        GetAirQualityTool::class,
        GetSportsScoreTool::class,
        GetTeamStatsTool::class,
        GetMatchScheduleTool::class,
        GetNewsHeadlinesTool::class,
        GetNewsSentimentTool::class,
        SearchNewsTool::class,
        GetStockQuoteTool::class,
        GetStockHistoryTool::class,
        GetEarningsCalendarTool::class,
        GetBinancePriceTool::class,
        GetCoinbasePriceTool::class,
        GetKrakenPriceTool::class,
        GetFlightStatusTool::class,
        SearchHotelsTool::class,
        GetCurrencyExchangeRateTool::class,
        GeocodeAddressTool::class,
        ReverseGeocodeTool::class,
        GetTimezoneTool::class,
        GetMoonPhaseTool::class,
        GetSunsetTool::class,
        GetHolidaysTool::class,
        GetWikipediaSummaryTool::class,
        TranslateTextTool::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];

    /** @return array<int, class-string> */
    public static function toolClasses(): array
    {
        return (new \ReflectionClass(static::class))->getDefaultProperties()['tools'];
    }
}
