<?php

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

#[Provider(Lab::xAI)]
#[Model('grok-4-1-fast-non-reasoning')]
class SuggestionsAgent implements Agent
{
    use Promptable;

    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        You generate follow-up questions for a Polymarket prediction markets chatbot.
        Given the last exchange, return ONLY a valid JSON array of exactly 2 short, specific follow-up questions the user might want to ask next.
        Keep each question under 60 characters. No explanation, no markdown, no preamble — just the JSON array.
        Example: ["What is the current price?", "Show me the order book depth"]
        INSTRUCTIONS;
    }
}
