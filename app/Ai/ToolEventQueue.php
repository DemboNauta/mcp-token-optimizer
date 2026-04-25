<?php

namespace App\Ai;

class ToolEventQueue
{
    private static array $events = [];

    public static function push(string $type, array $data): void
    {
        self::$events[] = compact('type', 'data');
    }

    /** @return list<array{type: string, data: array}> */
    public static function flush(): array
    {
        $events = self::$events;
        self::$events = [];

        return $events;
    }

    public static function clear(): void
    {
        self::$events = [];
    }
}
