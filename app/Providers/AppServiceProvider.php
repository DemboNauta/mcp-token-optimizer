<?php

namespace App\Providers;

use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Log every failed external HTTP call so errors are visible in `php artisan serve`
        Event::listen(ResponseReceived::class, function (ResponseReceived $event): void {
            if (! $event->response->successful()) {
                $status = $event->response->status();
                $url = $event->request->url();
                Log::error("[HTTP] {$status} {$url}");
            }
        });
    }
}
